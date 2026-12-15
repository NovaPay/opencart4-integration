<?php
namespace Opencart\Catalog\Controller\Extension\Novapay\Payment;

use Opencart\System\Library\Log;
use Opencart\System\Library\Url;

require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/ApiClient.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/GetStatus.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/Session.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/Payment.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/CompleteHold.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/VoidSession.php');

use Novapay\Api\ApiClient;

class Novapay extends \Opencart\System\Engine\Controller 
{

	public function addStyle(string &$route, array &$args): void {
        $this->document->addStyle('extension/novapay/catalog/view/stylesheet/novapay.css');
    }

    public function index(): string {
        if (!$this->config->get('payment_novapay_status')) {
            return '';
        }

        $this->load->language('extension/novapay/payment/novapay');

        // $this->document->addStyle('extension/novapay/catalog/view/stylesheet/novapay.css');
        // $this->document->addScript('extension/novapay/catalog/view/javascript/novapay.js');
        $data['heading_title'] = $this->language->get('heading_title');
        $data['text_content'] = $this->language->get('text_content');

        $data['action'] = $this->url->link(
            'extension/novapay/payment/novapay.createOrder', '', true
        );

        $data['button_confirm'] = $this->language->get('button_confirm');
        $data['token_error'] = $this->language->get('token_error');
        $data['order_id'] = $this->session->data['order_id'];
		$data['language'] = $this->session->data['language'] ?? $this->config->get('config_language');

        return $this->load->view('extension/novapay/payment/novapay', $data);
    }

	public function createOrder()
	{
		$this->load->language('extension/novapay/payment/novapay');

		$logingEnabled = true;
		if (1 !== (int)$this->config->get('payment_novapay_payment_is_log')) {
            $logingEnabled = false;
        }

		$this->apiClient = new ApiClient(
            	$this->config->get('payment_novapay_payment_public_key'),
            	$this->config->get('payment_novapay_payment_private_key'),
            	!$this->config->get('payment_novapay_payment_is_test_mode')
        );

		$json = [];

		$orderId = $this->session->data['order_id'];

		$this->load->model('checkout/order');

		$postback_url = $this->url->link(
			'extension/novapay/payment/novapay.postBack', '', true
		);

		$queryArgs = [];

		$success_url = $this->config->get('payment_novapay_payment_success_url') !== ""
			? $this->config->get('payment_novapay_payment_success_url')
			: $this->url->link('extension/novapay/payment/novapay.success', $queryArgs, true);

		$fail_url = $this->config->get('payment_novapay_payment_fail_url')  !== ""
			? $this->config->get('payment_novapay_payment_fail_url')
			: $this->url->link('extension/novapay/payment/novapay.failed', $queryArgs, true);

		$order = $this->model_checkout_order->getOrder($orderId);

		// Ensure oc_order reflects NovaPay if the user switched payment methods back and forth
		if (isset($this->session->data['payment_method']) && $this->session->data['payment_method']['code'] === 'novapay.novapay') {
			if ($order['payment_method'] !== 'novapay.novapay') {
				$this->db->query("UPDATE `" . DB_PREFIX . "order` SET 
					`payment_method` = '" . $this->db->escape(json_encode($this->session->data['payment_method'])) . "'
					WHERE `order_id` = '" . (int)$orderId . "'");
				$order = $this->model_checkout_order->getOrder($orderId);
			}
		}


		if (!$this->request->post['entry_pay_phone']) {
			$json['error']['warning'] = $this->language->get('NovaPay: pay phone required');
			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));
			return;
		}

        $version = explode('.', VERSION);
        $version = $version[0] ?? 'undefined';

		try {
            $bodyParams = [
                'merchant_id' => $this->config->get('payment_novapay_payment_merchant_id'),
                'client_first_name' => isset($order['firstname']) ? $order['firstname'] : '',
                'client_last_name' => isset($order['lastname']) ? $order['lastname'] : '',
                'client_patronymic' => '',
                'client_phone' => $this->request->post['entry_pay_phone'],
                'client_email' => isset($order['email']) ? $order['email'] : '',
                'metadata' => [
                    'order_id' => $orderId,
                    'source_name' => 'OpenCart',
                    'version' => $version,
                    'build' => VERSION
                ],
                'callback_url' => $postback_url,
                'success_url' => $success_url,
                'fail_url' => $fail_url,
                'success_redirect_timeout' => $this->config->get('payment_novapay_payment_success_redirect_timeout')
            ];

            $sessionResponse = $this->apiClient->send('POST', '/session', $bodyParams);

            $sessionId = isset($sessionResponse['id']) ? $sessionResponse['id'] : null;
            if ($logingEnabled) {
                $this->customLog($this->apiClient->getFormattedLogData());
            }
        } catch (\Exception $e) {
            $this->customLog($this->apiClient->getFormattedLogData());
            $error = $this->language->get($e->getMessage());
            $json['error'] = ['warning' => $error];
            $this->response->addHeader('Content-Type: application/json');
		    $this->response->setOutput(json_encode($json));
            return;
        }

		if ($logingEnabled) {		
			$this->customLog($this->apiClient->getFormattedLogData());
		}

		$this->load->model('account/order');
		$products = $this->model_account_order->getProducts($orderId);

		$items = [];
		foreach ($products as $item) {
			if ((float)$item['price'] <= 0) {
				continue;
			}

			$base_product_price = $item['price'];
            $converted_product_price = $this->currency->convert(
                $base_product_price, 
                $this->config->get('config_currency'), 
                $this->session->data['currency']
            );
            $final_product_price = round($converted_product_price, 2);

            $base_product_total = $item['total'];
            $converted_product_total = $this->currency->convert(
                $base_product_total, 
                $this->config->get('config_currency'), 
                $this->session->data['currency']
            );
            $final_product_total = round($converted_product_total, 2);

			$items[] = [
                'description' => $item['name'],
                'count' => $final_product_total / $final_product_price,
                'price' => $final_product_price
            ];
		}

		if (isset($order['shipping_method']) && (float)$order['shipping_method']['cost'] > 0) {

            $base_shipping_method_cost = $order['shipping_method']['cost'];
            $converted_shipping_method_cost = $this->currency->convert(
                $base_shipping_method_cost, 
                $this->config->get('config_currency'), 
                $this->session->data['currency']
            );
            $final_shipping_method_cost = round($converted_shipping_method_cost, 2);

			$items[] = [
                'description' => $order['shipping_method']['name'] ?? 'Delivery',
                'count' => 1,
                'price' => $final_shipping_method_cost ?? 0.1
            ];
		}

		$isHold = 1 === (int)$this->config->get('payment_novapay_payment_is_hold');

		$base_order_total = $order['total'];
        $converted_order_total = $this->currency->convert(
            $base_order_total, 
            $this->config->get('config_currency'), 
            $this->session->data['currency']
        );
        $final_order_total = round($converted_order_total, 2);

		try {
			$bodyPArams = [
				'merchant_id' => $this->config->get('payment_novapay_payment_merchant_id'),
				'session_id' => $sessionId,
				'amount' => $final_order_total,
				'external_id' => $orderId,
				'use_hold' => $isHold,
				'products' => $items
			];
			$payment =$this->apiClient->send('POST', '/payment', $bodyPArams);
			$transaction_id = (int)$payment['id'] ?? 0;

			$sessionId = $this->db->escape((string)$sessionId);
			$existingPayment = $this->db->query(
				"SELECT novapay_id FROM " . DB_PREFIX . "novapay_payment WHERE order_id = '" . (int)$orderId . "' LIMIT 1"
			);
			$setPart = "session_id = '" . $sessionId . "', is_hold = '" . (int)$isHold . "', transaction_id = '" . (int)$transaction_id . "'";

			if ($existingPayment->num_rows) {
				$this->db->query(
					"UPDATE " . DB_PREFIX . "novapay_payment SET " . $setPart . " WHERE novapay_id = '" . (int)$existingPayment->row['novapay_id'] . "'"
				);
			} else {
				$this->db->query(
					"INSERT INTO " . DB_PREFIX . "novapay_payment SET order_id = '" . (int)$orderId . "', " . $setPart
				);
			}

			$this->model_checkout_order->addHistory(
					$orderId,
					$this->config->get('payment_novapay_payment_Payment_Created_status_id')
				);

			$json['redirect'] = $payment['url'];

			unset($this->session->data['order_id']);

			$this->response->addHeader('Content-Type: application/json');
			$this->response->setOutput(json_encode($json));

			if ($logingEnabled) {		
				$this->customLog($this->apiClient->getFormattedLogData());
			}
		} catch (\Exception $e) {
			if ($logingEnabled) {		
				$this->customLog($this->apiClient->getFormattedLogData());
			}
			 $json['error']['warning'] = $this->language->get($e->getMessage());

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

		$logingEnabled = true;
		if (1 !== (int)$this->config->get('payment_novapay_payment_is_log')) {
            $logingEnabled = false;
        }

		$this->apiClient = new ApiClient(
            	$this->config->get('payment_novapay_payment_public_key'),
            	$this->config->get('payment_novapay_payment_private_key'),
            	!$this->config->get('payment_novapay_payment_is_test_mode')
        );

		try {
             $postBack2 = $this->apiClient->handlePostback();
        } catch (\Exception $e) {
            $this->customLog($this->apiClient->getFormattedLogData());
			$this->response->redirect($this->url->link('error/not_found', ), 404);
            return;
        }
        $postbackStatus = isset($postBack2['status']) ? strtolower($postBack2['status']) : null;
    	$sessionId = isset($postBack2['id']) ? strtolower($postBack2['id']) : null;
		$sessionId = $this->db->escape($sessionId);

		if($logingEnabled) {
			$this->customLog($this->apiClient->getFormattedLogData());
		}

		$orderNovaPay = $this->db->query("SELECT * FROM " . DB_PREFIX . "novapay_payment WHERE session_id = '" . $sessionId . "' LIMIT 1");
		if ($orderNovaPay->num_rows === 0) {
			$this->response->redirect($this->url->link('error/not_found', ), 404);
			return ;
		}

		$orderId = (int)$orderNovaPay->row['order_id'];
		$this->load->model('checkout/order');
		$order = $this->model_checkout_order->getOrder($orderId);

		$newStatus = (int)$this->config->get('payment_novapay_payment_Payment_' . ucfirst($postbackStatus) . '_status_id');
		if ($postbackStatus === 'voided' && $orderNovaPay->row['refunded_amount'] < $order['total'] ) {
			$newStatus = (int)$this->config->get('payment_novapay_payment_Payment_Paid_status_id');
		}

		$this->load->model('checkout/order');
		$this->model_checkout_order
			->addHistory(
				(int)$orderId,
				$newStatus,
				'NovaPay: PostBack: ' . $postbackStatus,
				true
			);
	}

	public function success()
	{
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

		$this->cart->clear();
        unset($this->session->data['shipping_method'], $this->session->data['payment_method'], $this->session->data['order_id'], $this->session->data['cart']);
        $this->session->data['cart'] = array();

		$this->response->redirect($this->url->link('checkout/success', 'language=' . $this->config->get('config_language'), true));
	}

	public function failed()
	{
		$this->load->language('extension/novapay/payment/novapay');

		$this->load->controller('account/login.validate');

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
			//'language' => $this->config->get('config_language'),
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

	private function customLog($logDataPrepared)
    {
        $log = new Log('novapay_payment.log');
        $timestamp = date('Y-m-d H:i:s');

        $log->write("[" . $timestamp . "] " . $logDataPrepared . "\n\n");
    }
}
