<?php

declare(strict_types=1);

namespace NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Extension;

\defined('_JEXEC') or die;

use J2Commerce\Component\J2commerce\Administrator\Library\Plugins\PluginLayoutTrait;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service\Endpoints;
use NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service\Gateway;
use NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service\Settings;
use NoCustPayJ2commerce\Plugin\J2Commerce\PaymentNocustpay\Service\WebhookResponse;

final class PaymentNocustpay extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;
    use PluginLayoutTrait;

    protected $autoloadLanguage = true;

    protected $_name = Endpoints::ELEMENT;

    protected $_type = 'j2commerce';

    private ?Gateway $gateway = null;

    public function __construct(DispatcherInterface $dispatcher, array $config, DatabaseInterface $database)
    {
        parent::__construct($dispatcher, $config);

        $this->setDatabase($database);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'onJ2CommerceGetPaymentPlugins' => 'onGetPaymentPlugins',
            'onJ2CommercePrePayment' => 'onPrePayment',
            'onJ2CommercePostPayment' => 'onPostPayment',
            'onJ2CommerceProcessWebhook' => 'onProcessWebhook',
            'onAjaxPayment_nocustpay' => 'onAjax',
            'onExtensionBeforeSave' => 'onExtensionBeforeSave',
        ];
    }

    public function onGetPaymentPlugins(Event $event): void
    {
        $result = $event->getArgument('result', []);
        $result[] = ['element' => $this->_name, 'name' => $this->gateway()->settings->title(), 'image' => ''];
        $event->setArgument('result', $result);
    }

    public function onPrePayment(Event $event): void
    {
        [$element, $data] = $this->payloadOf($event);
        if ($element !== $this->_name) {
            return;
        }

        $settings = $this->gateway()->settings;
        $vars = (object) [
            'title' => $settings->title(),
            'description' => $settings->description(),
            'order_id' => (string) ($data['order_id'] ?? ''),
            'orderpayment_id' => (int) ($data['orderpayment_id'] ?? 0),
            'orderpayment_type' => $this->_name,
        ];

        $this->appendResult($event, $this->resolvePluginLayout('prepayment', ['vars' => $vars]));
    }

    public function onPostPayment(Event $event): void
    {
        [$element] = $this->payloadOf($event);
        if ($element !== $this->_name) {
            return;
        }

        $input = Factory::getApplication()->getInput();

        $this->appendResult($event, match ($input->getString('paction')) {
            'process' => $this->gateway()->checkoutProcessor()->process($input->getString('order_id'))->toJson(),
            'display' => $this->messageLayout('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_DISPLAY'),
            'cancel' => $this->messageLayout('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_CANCELLED'),
            default => $this->messageLayout('PLG_J2COMMERCE_PAYMENT_NOCUSTPAY_UNAVAILABLE'),
        });
    }

    public function onProcessWebhook(Event $event): void
    {
        [$element] = $this->payloadOf($event);
        if ($element !== $this->_name) {
            return;
        }

        $event->setArgument('result', $this->handleWebhook()->toEventResult());
    }

    public function onAjax(Event $event): void
    {
        $app = Factory::getApplication();
        $input = $app->getInput();

        match ($input->getCmd('task')) {
            'webhook' => $this->answerWebhook(),
            'return' => $app->redirect($this->gateway()->returnHandler()->redirectUrl(
                $input->getString('order_id'),
                $input->getString('token'),
                $input->getString('session_id')
            )),
            default => null,
        };
    }

    public function onExtensionBeforeSave(BeforeSaveEvent $event): void
    {
        $table = $event->getItem();
        if ($event->getContext() !== 'com_plugins.plugin' || ($table->element ?? '') !== $this->_name || ($table->folder ?? '') !== $this->_type) {
            return;
        }

        $database = $this->getDatabase();
        $extensionId = (int) $table->extension_id;
        $query = $database->getQuery(true)
            ->select($database->quoteName('params'))
            ->from($database->quoteName('#__extensions'))
            ->where($database->quoteName('extension_id') . ' = :extensionId')
            ->bind(':extensionId', $extensionId, ParameterType::INTEGER);

        $table->params = Settings::keepingSavedSecrets((string) $table->params, (string) $database->setQuery($query)->loadResult());
    }

    private function answerWebhook(): never
    {
        $app = Factory::getApplication();
        $response = $this->handleWebhook();

        $app->setHeader('status', $response->status, true);
        $app->setHeader('Content-Type', 'text/plain; charset=utf-8', true);
        $app->sendHeaders();
        echo $response->message;
        $app->close();
    }

    private function handleWebhook(): WebhookResponse
    {
        $signature = Factory::getApplication()->getInput()->server->getString('HTTP_X_WEBHOOK_SIGNATURE');

        return $this->gateway()->incomingWebhook()->handle((string) file_get_contents('php://input'), $signature !== '' ? $signature : null);
    }

    private function messageLayout(string $languageKey): string
    {
        return $this->resolvePluginLayout('message', ['vars' => (object) ['message' => Text::_($languageKey)]]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function payloadOf(Event $event): array
    {
        $arguments = $event->getArguments();

        return [(string) ($arguments[0] ?? ''), (array) ($arguments[1] ?? [])];
    }

    private function appendResult(Event $event, string $html): void
    {
        $result = $event->getArgument('result', []);
        $result[] = $html;
        $event->setArgument('result', $result);
    }

    private function gateway(): Gateway
    {
        return $this->gateway ??= new Gateway($this->params, $this->getDatabase());
    }
}
