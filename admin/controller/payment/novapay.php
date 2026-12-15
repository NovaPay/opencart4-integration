<?php
namespace Opencart\Admin\Controller\Extension\Novapay\Payment;

require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/ApiClient.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/GetStatus.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/Session.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/Payment.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/CompleteHold.php');
require_once(DIR_EXTENSION . 'novapay/system/library/novapay-payment/Novapay/Request/VoidSession.php');

use DateTime;
use Exception;
use Novapay\Api\ApiClient;
use Opencart\System\Library\Log;
use Opencart\System\Library\Url;

class Novapay extends \Opencart\System\Engine\Controller {

    public function index(): void {
        $this->load->language('extension/novapay/payment/novapay');
        $this->document->setTitle($this->language->get('heading_title'));

        $data['breadcrumbs'] = [];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment')
        ];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/novapay/payment/novapay', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['save'] = $this->url->link('extension/novapay/payment/novapay.save', 'user_token=' . $this->session->data['user_token']);
        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');

        $data['payment_novapay_status'] = isset($this->request->post['payment_novapay_status']) ? $this->request->post['payment_novapay_status'] : $this->config->get('payment_novapay_status');

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        //entry
        $data['entry_sort_order'] = $this->language->get('entry_sort_order');
        $data['entry_merchant_id'] = $this->language->get('entry_merchant_id');
		$data['entry_recipient_identifier'] = $this->language->get('entry_recipient_identifier');
        $data['entry_merchant_id_help'] = $this->language->get('entry_merchant_id_help');
        $data['entry_public_key'] = $this->language->get('entry_public_key');
        $data['entry_private_key'] = $this->language->get('entry_private_key');
        $data['entry_success_url'] = $this->language->get('entry_success_url');
        $data['entry_success_url_help'] = $this->language->get('entry_success_url_help');
        $data['entry_fail_url'] = $this->language->get('entry_fail_url');
        $data['entry_fail_url_help'] = $this->language->get('entry_fail_url_help');
        $data['entry_is_clean_cart'] = $this->language->get('entry_is_clean_cart');
        $data['entry_postback_url'] = $this->language->get('entry_postback_url');
		$data['entry_success_redirect_timeout'] = $this->language->get('entry_success_redirect_timeout');

		$queryArgs = [];

		$url = new Url($this->config->get('config_url'), $this->config->get('config_ssl'));

        $data['help_success_url'] = $this->language->get('help_success_url') . $url->link('extension/novapay/payment/novapay.success', $queryArgs, HTTP_CATALOG);
        $data['help_fail_url'] = $this->language->get('help_fail_url') . $url->link('extension/novapay/payment/novapay.failed', $queryArgs, HTTP_CATALOG);
        $data['help_postback_url'] = $url->link('extension/novapay/payment/novapay.postBack', '', HTTP_CATALOG);

        $data['text_test_mode'] = $this->language->get('text_test_mode');
        $data['entry_is_test_mode'] = $this->language->get('is_test_mode');
        $data['entry_is_test_mode_help'] = $this->language->get('entry_is_test_mode_help');
        $data['entry_is_log'] = $this->language->get('is_log');
        $data['entry_is_log_help'] = $this->language->get('entry_is_log_help');
        $data['entry_is_hold'] = $this->language->get('entry_is_hold');
        $data['button_save'] = $this->language->get('button_save');
        $data['button_cancel'] = $this->language->get('button_cancel');
        $data['tab_general'] = $this->language->get('tab_general');

        $data['entry_order_status_Payment_Created'] = $this->language->get('entry_order_status_Payment_Created');
        $data['entry_order_status_Payment_Expired'] = $this->language->get('entry_order_status_Payment_Expired');
        $data['entry_order_status_Payment_Processing'] = $this->language->get('entry_order_status_Payment_Processing');
        $data['entry_order_status_Payment_Holded'] = $this->language->get('entry_order_status_Payment_Holded');
		$data['entry_order_status_Payment_Hold_confirmed'] = $this->language->get('entry_order_status_Payment_Hold_confirmed');
        $data['entry_order_status_Payment_Paid'] = $this->language->get('entry_order_status_Payment_Paid');
        $data['entry_order_status_Payment_Failed'] = $this->language->get('entry_order_status_Payment_Failed');
        $data['entry_order_status_Payment_Voided'] = $this->language->get('entry_order_status_Payment_Voided');

        $this->load->model('localisation/order_status');
        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();


        $data['payment_novapay_payment_status'] = $this->config->get('payment_novapay_payment_status');
        $data['payment_novapay_payment_checkout_sort_order'] = $this->config->get('payment_novapay_payment_checkout_sort_order');
        $data['payment_novapay_payment_merchant_id'] = $this->config->get('payment_novapay_payment_merchant_id');
		$data['payment_novapay_payment_recipient_identifier'] = $this->config->get('payment_novapay_payment_recipient_identifier');
        $data['payment_novapay_payment_public_key'] = $this->config->get('payment_novapay_payment_public_key');
        $data['payment_novapay_payment_private_key'] = $this->config->get('payment_novapay_payment_private_key');
        $data['payment_novapay_payment_success_url'] = $this->config->get('payment_novapay_payment_success_url') ?? 'extension/payment/novapay_payment/success';
        $data['payment_novapay_payment_fail_url'] = $this->config->get('payment_novapay_payment_fail_url') ?? 'extension/payment/novapay_payment/failed';
        $data['payment_novapay_payment_is_hold'] = $this->config->get('payment_novapay_payment_is_hold');
        $data['payment_novapay_payment_is_test_mode'] = $this->config->get('payment_novapay_payment_is_test_mode');
        $data['payment_novapay_payment_is_log'] = $this->config->get('payment_novapay_payment_is_log');
		$data['payment_novapay_payment_success_redirect_timeout'] = $this->config->get('payment_novapay_payment_success_redirect_timeout') ?? 5;

        $data['payment_novapay_payment_Payment_Created_status_id'] = $this->config->get('payment_novapay_payment_Payment_Created_status_id');
        $data['payment_novapay_payment_Payment_Expired_status_id'] = $this->config->get('payment_novapay_payment_Payment_Expired_status_id');
        $data['payment_novapay_payment_Payment_Processing_status_id'] = $this->config->get('payment_novapay_payment_Payment_Processing_status_id');
        $data['payment_novapay_payment_Payment_Holded_status_id'] = $this->config->get('payment_novapay_payment_Payment_Holded_status_id');
		$data['payment_novapay_payment_Payment_Hold_confirmed_status_id'] = $this->config->get('payment_novapay_payment_Payment_Hold_confirmed_status_id');
        $data['payment_novapay_payment_Payment_Paid_status_id'] = $this->config->get('payment_novapay_payment_Payment_Paid_status_id');
        $data['payment_novapay_payment_Payment_Failed_status_id'] = $this->config->get('payment_novapay_payment_Payment_Failed_status_id');
        $data['payment_novapay_payment_Payment_Voided_status_id'] = $this->config->get('payment_novapay_payment_Payment_Voided_status_id');

        $this->response->setOutput($this->load->view('extension/novapay/payment/novapay', $data));
    }

    public function save(): void {
        $this->load->language('extension/novapay/payment/novapay');

        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/novapay/payment/novapay')) {
            $json['error']['warning'] = $this->language->get('error_permission');
        }

        if (!$this->request->post['payment_novapay_payment_merchant_id']) {
            $json['error']['warning'] = $this->language->get('error_merchant_id');
        }

        if (!$this->request->post['payment_novapay_payment_public_key']) {
            $json['error']['warning'] = $this->language->get('error_public_key');
        }

        if (!$this->request->post['payment_novapay_payment_private_key']) {
            $json['error']['warning'] = $this->language->get('error_private_key');
        }

		$url1 = html_entity_decode($this->request->post['payment_novapay_payment_success_url'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
		if (mb_strlen($url1) > 255) {
			$json['error']['warning'] = $this->language->get('error_success_url');
		} else {
			$this->request->post['payment_novapay_payment_success_url'] = $url1;
		}

		$url2 = html_entity_decode($this->request->post['payment_novapay_payment_fail_url'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
		if (mb_strlen($url2) > 255) {
			$json['error']['warning'] = $this->language->get('error_fail_url');
		} else {
			$this->request->post['payment_novapay_payment_fail_url'] = $url2;
		}

		 if (empty($this->request->post['payment_novapay_payment_public_key'])) {
            $json['error']['warning'] = $this->language->get('error_public_key');
        }
		if (empty($this->request->post['payment_novapay_payment_private_key'])) {
            $json['error']['warning'] = $this->language->get('error_private_key');
        }

        if (!$json) {
            $this->load->model('setting/setting');
            $this->model_setting_setting->editSetting('payment_novapay', $this->request->post);

            $json['success'] = $this->language->get('text_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

	public function order()
	{
		$this->load->language('extension/novapay/payment/novapay');

		if (isset($this->request->get['error'])) {
			$this->session->data['error_warning'] = $this->request->get['error'];
		}

		$logingEnabled = true;
		if (1 !== (int)$this->config->get('payment_novapay_payment_is_log')) {
            $logingEnabled = false;
        }

		$data['hold_yes'] = $this->language->get('hold_yes');
		$data['hold_no'] = $this->language->get('hold_no');
		$data['complete_name'] = $this->language->get('complete_name');
		$data['entry_payment_status'] = $this->language->get('entry_payment_status');
		$data['entry_is_hold'] = $this->language->get('entry_is_hold');
		$data['entry_session_id'] = $this->language->get('entry_session_id');

		$data['export_operations_name'] = $this->language->get('export_operations_name');

		$data['order_id'] = (int)$this->request->get['order_id'];
		$data['user_token'] = $this->request->get['user_token'];

		$order = $this->db->query("SELECT * FROM " . DB_PREFIX . "order WHERE order_id = '" . $data['order_id'] . "'");

		$orderNov = $this->db->query("SELECT * FROM " . DB_PREFIX . "novapay_payment WHERE order_id = '" . $data['order_id'] . "' LIMIT 1");
		if ($orderNov->num_rows == 0) {
			return;
		}

		$this->load->model('sale/order');
        
		$order_info = $this->model_sale_order->getOrder($data['order_id']);

		$data['order_products'] = $this->model_sale_order->getProducts((int)$data['order_id']);

		if ($order_info) {
			$products = $this->model_sale_order->getProducts((int)$data['order_id']);

			foreach ($products as $product) {
				// Optional: include tax if your store displays prices with tax
				$unit_price_base = (float)$product['price'] + ($this->config->get('config_tax') ? (float)$product['tax'] : 0);
				$line_total_base = (float)$product['total'] + ($this->config->get('config_tax') ? ((float)$product['tax'] * (int)$product['quantity']) : 0);

				$products_data[] = [
					'order_product_id' => (int)$product['order_product_id'],
					'product_id'       => (int)$product['product_id'],
					'name'             => $product['name'],
					'model'            => $product['model'],
					'quantity'         => (int)$product['quantity'],

					'price'            => $this->currency->format(
						$unit_price_base,
						(string)$order_info['currency_code'],
						(float)$order_info['currency_value'],
						false
					),
					'total'            => $this->currency->format(
						$line_total_base,
						(string)$order_info['currency_code'],
						(float)$order_info['currency_value'],
						false
					),

					// Raw numeric floats in the order's currency (for APIs, exports, or math)
					'price_raw'        => $this->currency->format(
						$unit_price_base,
						(string)$order_info['currency_code'],
						(float)$order_info['currency_value'],
						false
					),
					'total_raw'        => $this->currency->format(
						$line_total_base,
						(string)$order_info['currency_code'],
						(float)$order_info['currency_value'],
						false
					),

					// Selected product options (size, color, etc.)
					'option'           => $this->model_sale_order->getOptions($data['order_id'], (int)$product['order_product_id'])
				];
			}

			if (!empty($products_data)) {
				$data['order_products'] = $products_data;
			}
		}

		$shipping = $this->db->query("SELECT `title`, `value` FROM `" . DB_PREFIX . "order_total` WHERE `order_id` = '" . $data['order_id'] . "' AND `code` = 'shipping' ORDER BY `sort_order` LIMIT 1");
		
		$data['shipping_total'] = (float)($shipping->row['value'] ?? 0);
		if ($order_info) {
            // Raw converted float (e.g., 1450.0)
            $data['shipping_total'] = $this->currency->format(
                (float)$shipping->row['value'],
                (string)$order_info['currency_code'],
                (float)$order_info['currency_value'],
                false
            );
		}

		$data['shipping_title'] = $shipping->row['title'] ?? '';

		$data['entry_holded_amount'] = $this->language->get('entry_holded_amount');
		$data['entry_refund_product'] = $this->language->get('entry_refund_product');
		$data['entry_refund_item_id'] = $this->language->get('entry_refund_item_id');
		$data['entry_refund_unit_price'] = $this->language->get('entry_refund_unit_price');
		$data['entry_refund_quantity'] = $this->language->get('entry_refund_quantity');
		$data['entry_refund_item_amount'] = $this->language->get('entry_refund_item_amount');
		$data['entry_refund_amount'] = $this->language->get('entry_refund_amount');
		$data['holded_amount'] = (float)$orderNov->row['holded_amount'];
		$data['refunded_amount'] = (float)$orderNov->row['refunded_amount'];
		$refundDetailsJson = html_entity_decode(
			(string)($orderNov->row['refund_details'] ?? ''),
			ENT_QUOTES | ENT_HTML5,
			'UTF-8'
		);
		$refundDetails = json_decode($refundDetailsJson, true);
		$data['refund_details'] = is_array($refundDetails) ? $refundDetails : [];
		$data['isHold'] = 1 === (int)$orderNov->row['is_hold'];
		$data['show_complete_hold'] = false;
		$data['show_refund'] = false;
		$data['show_refund_by_items'] = true;
		$data['holded_status_of_order'] = false;
		if ($data['isHold']) {
			if ($order->row['order_status_id'] == $this->config->get('payment_novapay_payment_Payment_Holded_status_id')) {
				$data['holded_status_of_order'] = true;
				$order_timestamp = strtotime($order->row['date_added']); 
				$time_limit = strtotime('-29 days');
				$data['show_complete_hold'] = true;
				$data['show_refund'] = true;
				$data['show_refund_by_items'] = false;
				if ($order_timestamp < $time_limit) {
					$data['show_complete_hold'] = false;
				}

				if ($data['holded_amount'] != 0) {
					$data['show_complete_hold'] = false;
					$data['show_refund'] = false;
				}

				if ($data['refunded_amount'] != 0) {
					$data['show_complete_hold'] = false;
				}
			}
		}

		if ($order->row['order_status_id'] == $this->config->get('payment_novapay_payment_Payment_Paid_status_id')) {
			$data['show_refund'] = true;
			$data['show_refund_by_items'] = true;
		}

		if ($orderNov->row['refunded_amount'] > 0) {
			$data['show_refund'] = false;
			$data['show_refund_by_items'] = false;
		}

		$data['show_refund_banner'] = false;
		if ($order->row['order_status_id'] == $this->config->get('payment_novapay_payment_Payment_Paid_status_id')
			&& $data['show_refund']) {
			$data['show_refund_banner'] = true;
			$data['show_refund_by_items'] = true;
		}

		$data['novapay_status'] = 0;
		$data['novapay_id'] = $orderNov->row['session_id'] ?? null;

		try {
			$this->apiClient = new ApiClient(
            	$this->config->get('payment_novapay_payment_public_key'),
            	$this->config->get('payment_novapay_payment_private_key'),
            	!$this->config->get('payment_novapay_payment_is_test_mode')
        	);
            $r = $this->apiClient->send('POST', '/get-status', [
                'merchant_id' => $this->config->get('payment_novapay_payment_merchant_id'),
                'session_id' => $data['novapay_id']
            ]);
			$data['payment_system_public_id'] = isset($r['operations'][0]['transaction_id']) ? $r['operations'][0]['transaction_id'] : null;
            $data['novapay_status'] = isset($r['status']) ? $r['status'] : 0;
            $data['novapay_status'] = $this->language->get('entry_order_status_Payment_' . ucfirst(strtolower($data['novapay_status'])));
            if ($logingEnabled) {
                $this->customLog($this->apiClient->getFormattedLogData());
            }
        } catch (\Exception $e) {
            $this->customLog($this->apiClient->getFormattedLogData());
            $data['novapay_status'] = $this->language->get('entry_payment_status_undefined') . ' (' . $e->getMessage() . ')';
        }
		
		$data['total'] = round($order->row['total'], 2);

		$this->load->model('sale/order');
        $order_info = $this->model_sale_order->getOrder($data['order_id']);

        if ($order_info) {
            // Raw converted float (e.g., 1450.0)
            $data['total'] = $this->currency->format(
                (float)$order_info['total'],
                (string)$order_info['currency_code'],
                (float)$order_info['currency_value'],
                false
            );
        }
		

		$data['refund_banner'] = $this->language->get('refund_banner');

		$data['action_url'] = $this->url->link(
			'extension/novapay/payment/novapay.updateOrder',
			[
				'user_token' =>  $this->session->data['user_token'],
				'order_id' => $this->request->get['order_id'],
			],
			true
		);
		$data['order_block_url'] = $this->url->link(
			'extension/novapay/payment/novapay.order',
			[
				'user_token' => $this->session->data['user_token'],
				'order_id' => $data['order_id']
			],
			true
		);

		$data['user_token'] = $this->session->data['user_token'];

		$output = $this->load->view('extension/novapay/payment/novapay_order', $data);

		if (($this->request->get['route'] ?? '') === 'extension/novapay/payment/novapay.order') {
			$this->response->setOutput($output);
		}

		return $output;
	}

	public function updateOrder()
	{
		$logingEnabled = true;
		if (1 !== (int)$this->config->get('payment_novapay_payment_is_log')) {
            $logingEnabled = false;
        }

		$link = $this->url->link('sales/order', 'user_token=' . $this->session->data['user_token']);
		if (isset($this->request->get['order_id'])) {
			$link = $this->url->link(
				'sale/order/info',
				[
					'user_token' => $this->session->data['user_token'],
					'order_id' => (int)$this->request->get['order_id'],

				], true
			);
		}

		if($this->request->server['REQUEST_METHOD'] === 'POST') {
			$this->load->language('extension/novapay/payment/novapay');
			$butt = $this->request->post['button_name'];
			$orderId = (int)$this->request->post['order_id'];
			$orderNovaPay = $this->db->query("SELECT * FROM " . DB_PREFIX . "novapay_payment WHERE order_id = '" . $orderId . "' LIMIT 1");

			if (!isset($orderNovaPay)) {
				$this->session->data['error_warning'] = $this->language->get('Order not found');
				$this->response->redirect(
					$this->url->link(
						$link, '', true
					)
				);
			}

			$this->load->model('sale/order');
			$error = '';

			$this->apiClient = new ApiClient(
            	$this->config->get('payment_novapay_payment_public_key'),
            	$this->config->get('payment_novapay_payment_private_key'),
            	!$this->config->get('payment_novapay_payment_is_test_mode')
        	);

			$order_oc = $this->db->query("SELECT * FROM " . DB_PREFIX . "order WHERE order_id = '" . $orderId . "' LIMIT 1");

			$prefix = DB_PREFIX;
			$date_added = (new DateTime())->format('Y-m-d H:i:s');

			if ($butt == 'novapay-confirm-hold') {
				$orderTotal = $order_oc->row['total'];
				$hold_sum = (float)$this->request->post['amount'];
				try {
					$params = [
						'merchant_id' => $this->config->get('payment_novapay_payment_merchant_id'),
						'session_id' => $orderNovaPay->row['session_id']
					];

					if (!empty($hold_sum) && $hold_sum < $orderTotal) {
						$params['operations'][] = [
								'id' => $this->request->post['payment_system_public_id'],
								'amount' => $hold_sum,
								'recipient_identifier' => $this->config->get('payment_novapay_payment_recipient_identifier')
						];
					}

					$this->apiClient->send('POST', '/complete-hold', $params);

					$comment = sprintf($this->language->get('complete-hold'), $this->request->post['amount']);
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, NULL, 0, '$comment', '{$date_added}')
SQL;
					$this->db->query($sql);

					$sql = <<<SQL
UPDATE {$prefix}novapay_payment SET holded_amount = {$hold_sum} WHERE novapay_id='{$orderNovaPay->row['novapay_id']}';
SQL;
					$this->db->query($sql);

					if ($logingEnabled) {
						$this->customLog($this->apiClient->getFormattedLogData());
					}
				} catch (\Exception $e) {
					if ($logingEnabled) {
						$this->customLog($this->apiClient->getFormattedLogData());
					}
					$error = $e->getMessage();
					$error = $this->language->get(addslashes($error));
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, NULL, 0, '{$error}', '{$date_added}')
SQL;
					$this->db->query($sql);
				}
			}

			if ($butt == 'novapay-refund') {
				$params = [
						'merchant_id' => $this->config->get('payment_novapay_payment_merchant_id'),
						'session_id' => $orderNovaPay->row['session_id']
				];

				$orderTotal = $order_oc->row['total'];
				$refund_amount = (float)$this->request->post['amount'];
				$holded_amount = $orderNovaPay->row['holded_amount'];

				if ($refund_amount != 0 && $refund_amount != $orderTotal && $refund_amount != $holded_amount) {
					$params['operations'][] = [
                    	'id' => $this->request->post['payment_system_public_id'],
                    	'refund_amount' => $refund_amount   
            		];
				}

				try {
					$refundDetails = html_entity_decode(
						(string)($this->request->post['refund_details'] ?? ''),
						ENT_QUOTES | ENT_HTML5,
						'UTF-8'
					);
					$decodedRefundDetails = json_decode($refundDetails, true);

					if (trim($refundDetails) === '' || (is_array($decodedRefundDetails) && empty($decodedRefundDetails['items']))) {
						$refundItems = [];

						foreach ($this->model_sale_order->getProducts($orderId) as $product) {
							$quantity = (int)$product['quantity'];
							$refundItems[] = [
								'item_id' => (string)$product['order_product_id'],
								'name' => $product['name'],
								'quantity' => $quantity,
								'amount' => ''
							];
						}

						$shipping = $this->db->query(
							"SELECT `title`, `value` FROM `" . DB_PREFIX . "order_total` WHERE `order_id` = '" . $orderId . "' AND `code` = 'shipping' ORDER BY `sort_order` LIMIT 1"
						);
						$shippingAmount = (float)($shipping->row['value'] ?? 0);

						if ($shippingAmount > 0) {
							$refundItems[] = [
								'item_id' => 'shipping',
								'name' => $shipping->row['title'],
								'quantity' => 1,
								'amount' => ''
							];
						}

						$refundDetails = json_encode([
							'amount' => $refund_amount,
							'items' => $refundItems
						], JSON_UNESCAPED_UNICODE);

						if ($refundDetails === false) {
							throw new \RuntimeException('Failed to encode refund details: ' . json_last_error_msg());
						}
					}

					$this->apiClient->send('POST', '/void', $params);

					$comment = sprintf($this->language->get('refund'), $this->request->post['amount']);
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, NULL, 0, '$comment', '{$date_added}')
SQL;
					$this->db->query($sql);

					$refundDetails = $this->db->escape($refundDetails);
					$sql = <<<SQL
UPDATE {$prefix}novapay_payment SET refunded_amount = {$refund_amount}, refund_details = '{$refundDetails}' WHERE novapay_id='{$orderNovaPay->row['novapay_id']}';
SQL;
					$this->db->query($sql);

					if ($logingEnabled) {
						$this->customLog($this->apiClient->getFormattedLogData());
					}

				} catch (Exception $e) {
					if ($logingEnabled) {
						$this->customLog($this->apiClient->getFormattedLogData());
					}

					$error = $e->getMessage();
					$error = $this->language->get(addslashes($error));
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, NULL, 0, '{$error}', '{$date_added}')
SQL;
					$this->db->query($sql);
				}

			}

			$link = $this->url->link(
				'sale/order.info',
				[
					'user_token' => $this->session->data['user_token'],
					'order_id' => $orderId,
					'error' => $error,

				], true
			);

			if ($error !== '') {
				$this->session->data['error_warning'] = $error;
				$this->response->redirect($link);
			} else {
				$this->response->redirect($link);
			}
		} else {
			$this->response->redirect(
				$this->url->link(
					$link, '', true
				)
			);
		}
	}

    public function install(): void {
        if ($this->user->hasPermission('modify', 'extension/payment')) {
            $this->load->model('extension/novapay/payment/novapay');

            $this->model_extension_novapay_payment_novapay->install();
        }
    }
    public function uninstall(): void {
		if ($this->user->hasPermission('modify', 'extension/payment')) {
			$this->load->model('extension/novapay/payment/novapay');

			$this->model_extension_novapay_payment_novapay->uninstall();
		}
	}

    private function customLog($logDataPrepared)
    {
        $log = new Log('novapay_payment.log');
        $timestamp = date('Y-m-d H:i:s');

        $log->write("[" . $timestamp . "] " . $logDataPrepared . "\n\n");
    }
}
