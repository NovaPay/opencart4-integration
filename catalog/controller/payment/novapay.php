<?php
namespace Opencart\Catalog\Controller\Extension\Novapay\Payment;

use Opencart\System\Library\Log;
use Opencart\System\Library\Url;

require_once(DIR_EXTENSION . 'novapay/vendor/autoload.php');

class Novapay extends \Opencart\System\Engine\Controller {

    public function index(): string {
        if (!$this->config->get('payment_novapay_status')) {
            return '';
        }

        $this->load->language('extension/novapay/payment/novapay');

        $this->document->addStyle('catalog/view/stylesheet/novapay.css');
        $this->document->addScript('catalog/view/javascript/novapay.js');
        $data['heading_title'] = $this->language->get('heading_title');
        $data['text_content'] = $this->language->get('text_content');

        $data['action'] = $this->url->link(
            'extension/novapay/payment/novapay.createOrder', '', true
        );

        $data['button_confirm'] = $this->language->get('button_confirm');
        $data['token_error'] = $this->language->get('token_error');
        $data['order_id'] = $this->session->data['order_id'];

        return $this->load->view('extension/novapay/payment/novapay', $data);
    }

	public function createOrder()
	{
		$this->load->language('extension/novapay/payment/novapay');

		$json = [];

		$orderId = $this->session->data['order_id'];

		$this->load->model('checkout/order');

		if ($this->config->get('payment_novapay_payment_is_test_mode')) {
			\Novapay\Payment\SDK\Model\Model::disableLiveMode();
		} else {
			\Novapay\Payment\SDK\Model\Model::enableLiveMode();
		}

		\Novapay\Payment\SDK\Model\Model::setPrivateKey($this->config->get('payment_novapay_payment_private_key'));
		\Novapay\Payment\SDK\Model\Model::setPublicKey($this->config->get('payment_novapay_payment_public_key'));
		\Novapay\Payment\SDK\Model\Model::setMerchantId($this->config->get('payment_novapay_payment_merchant_id'));

		$postback_url = $this->url->link(
			'extension/novapay/payment/novapay.postBack', '', true
		);

		$queryArgs = [
			'language' => $this->config->get('config_language'),
			'orderId' => $orderId,
		];

		$success_url = $this->config->get('payment_novapay_payment_success_url') !== ""
			? $this->config->get('payment_novapay_payment_success_url')
			: $this->url->link('extension/novapay/payment/novapay.success', $queryArgs, true);
        //extension/novapay/payment/novapay.success

		$fail_url = $this->config->get('payment_novapay_payment_fail_url')  !== ""
			? $this->config->get('payment_novapay_payment_fail_url')
			: $this->url->link('extension/novapay/payment/novapay.failed', $queryArgs, true);

		$callback = new \Novapay\Payment\SDK\Schema\Callback($postback_url, $success_url, $fail_url);

		$order = $this->model_checkout_order->getOrder($orderId);

		if (!$this->request->post['entry_pay_phone']) {
			$json['error']['warning'] = 'NovaPay: pay phone required';
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
			return;
		}

		$ukrNumberStr = $this->request->post['entry_pay_phone'];
        $ukrNumberStr = preg_replace('/[^0-9]/', '', $ukrNumberStr);

        $validPhoneNumber = false;

        if (strpos($ukrNumberStr, '380') !== 0 && strlen($ukrNumberStr) === 9) {
            $validPhoneNumber = true;
            $ukrNumberStr = "380" . $ukrNumberStr;
        }
        if (!$validPhoneNumber && strpos($ukrNumberStr, '38') !== 0 && strlen($ukrNumberStr) === 10) {
            $validPhoneNumber = true;
            $ukrNumberStr = "38" . $ukrNumberStr;
        }
        if (!$validPhoneNumber && strpos($ukrNumberStr, '3') !== 0 && strlen($ukrNumberStr) === 11) {
            $validPhoneNumber = true;
            $ukrNumberStr = "3" . $ukrNumberStr;
        }
        if(!$validPhoneNumber && strlen($ukrNumberStr) === 12 && strpos($ukrNumberStr, '380') === 0) {
            $validPhoneNumber = true;
        }

        if(!$validPhoneNumber) {
            $json['error']['warning'] = 'NovaPay: not valid phone number. Phone number format is +380XXXXXXXXX';
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));
            return;
        }
        $ukrNumberStr = "+" . $ukrNumberStr;

        $version = explode('.', VERSION);
        $version = $version[0] ?? 'undefined';

		$session = new \Novapay\Payment\SDK\Model\Session();
		$ok = $session->create(
			\Novapay\Payment\SDK\Model\Model::getMerchantId(),
			new \Novapay\Payment\SDK\Schema\Client(
				$order['firstname'] ?? null,
				$order['lastname'] ?? null,
				'', //patronymic
                $ukrNumberStr,
				$order['email'] ?? null
			),
			new \Novapay\Payment\SDK\Schema\Metadata([
                'order_id' => $orderId,
                'source_name' => 'OpenCart',
                'version' => $version,
                'build' => VERSION
                ]),
			$callback
		);

		$this->customLog($session);

		if (!$ok) {
			$res = $session->getResponse();

			$error = $res instanceof \Novapay\Payment\SDK\Schema\Response\Error\Error
				? $res->getMessage()
				: 'Cannot create payment session.';

			$note = sprintf(
				'NovaPay Error: "%s"',
				$error
			);

			$json['error']['warning'] = $note;

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));

			return;

		}

		$this->load->model('account/order');
		$products = $this->model_account_order->getProducts($orderId);

		$items = [];
		foreach ($products as $item) {
			$items[] = new \Novapay\Payment\SDK\Schema\Product(
				$item['name'], $item['price'], $item['total'] / $item['price']);
		}

		if (isset($order['shipping_method'])) {
			$items[] = new \Novapay\Payment\SDK\Schema\Product(
				$order['shipping_method']['name'] ?? 'Delivery',
					$order['shipping_method']['cost'] ?? 0.0, 1);
		}

		$isHold = 1 === (int)$this->config->get('payment_novapay_payment_is_hold');
        $isCleancart = 1 === (int)$this->config->get('payment_novapay_payment_is_clean_cart');

		$this->db->query("INSERT INTO "
			. DB_PREFIX . "novapay_payment SET order_id = '" . $orderId
			. "', session_id = '" . $session->id
			. "', is_hold = '" . $isHold . "'");

		$payment = new \Novapay\Payment\SDK\Model\Payment();
		$ok = $payment->create(
			\Novapay\Payment\SDK\Model\Model::getMerchantId(),
			$session->id,
			$items,
			round($order['total'], 2),
			$isHold,
			$orderId,
			null
		);

		$this->customLog($payment);

		if ($ok) {

			if ($isHold) {
				$this->model_checkout_order->addHistory(
					$orderId,
					$this->config->get('payment_novapay_payment_Payment_Holded_status_id')
				);
			} else {
				$this->model_checkout_order->addHistory(
					$orderId,
					$this->config->get('payment_novapay_payment_Payment_Created_status_id')
				);
			}
            if ($isCleancart) {
                $this->cart->clear();
                unset($this->session->data['shipping_method'], $this->session->data['payment_method'], $this->session->data['order_id'], $this->session->data['cart']);
                $this->session->data['cart'] = array();
            }

			$json['redirect'] = $payment->url;

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));

		} else {
            $json['error']['warning'] = $payment->getResponse()->message
                ?: $this->language->get['cancel_payment'];

            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode($json));

		}
	}

	public function postBack()
	{

		if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
			$this->response->redirect($this->url->link('error/not_found', ), 404);
			return ;
		}

		\Novapay\Payment\SDK\Model\Model::setPrivateKey($this->config->get('payment_novapay_payment_private_key'));
		\Novapay\Payment\SDK\Model\Model::setPublicKey($this->config->get('payment_novapay_payment_public_key'));
		\Novapay\Payment\SDK\Model\Model::setMerchantId($this->config->get('payment_novapay_payment_merchant_id'));

		$postback = new \Novapay\Payment\SDK\Model\Postback(
			file_get_contents('php://input'), // data
			apache_request_headers(),         // headers
			isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET',
			$_SERVER['REDIRECT_STATUS'] ?? 200,
			$_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1'
		);

		$postbackPostRequest = $postback->getRequest();

		$this->customLog($postbackPostRequest);

		$this->load->model('checkout/order');

		if (!$postback->verify(OPENSSL_ALGO_SHA1)) {
			$this->response->redirect($this->url->link('error/not_found', ), 404);
		}

		$sessionId = $postbackPostRequest->id;
		$orderId = $postbackPostRequest->metadata->order_id;

		$orderNovaPay = $this->db->query("SELECT * FROM " . DB_PREFIX . "novapay_payment WHERE order_id = '" . $orderId . "' AND session_id = '" . $sessionId . "' LIMIT 1");
		if ($orderNovaPay->num_rows === 0) {
			$this->response->redirect($this->url->link('error/not_found', ), 404);
			return ;
		}

		$this->load->model('checkout/order');
		$this->model_checkout_order
			->addHistory(
				(int)$orderId,
				(int)$this->config->get('payment_novapay_payment_Payment_' . ucfirst(strtolower($postback->getSession()->status)) . '_status_id'),
				'NovaPay: PostBack: ' . $postback->getSession()->status,
				true
			);
	}

	private function customLog(string|\Novapay\Payment\SDK\Model\Model $model)
	{
		if (1 !== (int)$this->config->get('payment_novapay_payment_is_log')) {
			return;
		}

		$log = new Log('novapay_payment.log');

		$timestamp = date('Y-m-d H:i:s');

		if (is_string($model)) {
			$log_message = "[{$timestamp}] {$model}\n\n";
			$log->write($log_message);
			return;
		}

		$className = get_class($model);
		$message = json_encode($model::getLog());
		$log_message = "[{$timestamp}] {$className} : {$message}\n";
		$log->write($log_message);
		$message = json_encode($model->getRequest()->jsonSerialize());
		$log_message = "[{$timestamp}] {$className} request : {$message}\n";
		$log->write($log_message);
		$message = json_encode($model->getResponse()->jsonSerialize());
		$log_message = "[{$timestamp}] {$className} response : {$message}\n\n";
		$log->write($log_message);
	}

	public function success()
	{
        $orderId = $this->request->get['orderId'] ?? $this->session->data['order_id'];

        if (null !== $orderId) {
            $this->load->model('checkout/order');

            $this->model_checkout_order
                ->addHistory(
                    (int)$orderId,
                    (int)$this->config->get('payment_novapay_payment_Payment_Paid_status_id',),
                    'NovaPay: Payment Success',
                    true
                );
        }

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_basket'),
            'href' => $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'))
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_checkout'),
            'href' => $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'))
        ];

        $queryArgs = [
            'language' => $this->config->get('config_language'),
        ];

        $success_url = $this->config->get('payment_novapay_payment_success_url')  !== ""
            ? $this->config->get('payment_novapay_payment_success_url')
            : $this->url->link('extension/novapay/payment/novapay.success', $queryArgs, true);

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_success'),
            'href' => $success_url
        ];

        if ($this->customer->isLogged()) {
            $data['text_message'] = sprintf(
                $this->language->get('Payment Success'), $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('account/download', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('information/contact', 'language=' . $this->config->get('config_language')));
        } else {
            $data['text_message'] = sprintf(
                $this->language->get('Payment Success'), $this->url->link('information/contact', 'language=' . $this->config->get('config_language')));
        }

        $data['column_left'] = $this->load->controller('common/column_left');
        $data['column_right'] = $this->load->controller('common/column_right');
        $data['content_top'] = $this->load->controller('common/content_top');
        $data['content_bottom'] = $this->load->controller('common/content_bottom');
        $data['footer'] = $this->load->controller('common/footer');
        $data['header'] = $this->load->controller('common/header');


		$this->response->setOutput($this->load->view('extension/novapay/payment/success', $data));
	}

	public function failed()
	{
		$this->load->language('extension/novapay/payment/novapay');

		$this->load->controller('account/login.validate');

        $orderId = $this->request->get['orderId'] ?? $this->session->data['order_id'];
		//$orderId = $this->session->data['order_id'] ?? null;
		if (null !== $orderId) {
			$this->load->model('checkout/order');

			$this->model_checkout_order
				->addHistory(
					(int)$orderId,
					(int)$this->config->get('payment_novapay_payment_Payment_Failed_status_id',),
					'NovaPay: Payment Failed',
					true
				);
		}

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_basket'),
			'href' => $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_checkout'),
			'href' => $this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'))
		];

		$queryArgs = [
			'language' => $this->config->get('config_language'),
		];

		$fail_url = $this->config->get('payment_novapay_payment_fail_url')  !== ""
			? $this->config->get('payment_novapay_payment_fail_url')
			: $this->url->link('extension/novapay/payment/novapay.failed', $queryArgs, true);

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_failed'),
			'href' => $fail_url
		];

		if ($this->customer->isLogged()) {
			$data['text_message'] = sprintf(
                $this->language->get('Payment Failed'), $this->url->link('account/account', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('account/order', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('account/download', 'language=' . $this->config->get('config_language') . '&customer_token=' . $this->session->data['customer_token']), $this->url->link('information/contact', 'language=' . $this->config->get('config_language')));
		} else {
			$data['text_message'] = sprintf(
                $this->language->get('Payment Failed'), $this->url->link('information/contact', 'language=' . $this->config->get('config_language')));
		}

		$data['continue'] = $this->url->link('common/home', 'language=' . $this->config->get('config_language'));

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('extension/novapay/payment/failed', $data));
	}
}
