<?php
namespace Opencart\Admin\Controller\Extension\Novapay\Payment;

require_once(DIR_EXTENSION . 'novapay/vendor/autoload.php');

use DateTime;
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
        $data['entry_merchant_id_help'] = $this->language->get('entry_merchant_id_help');
        $data['entry_public_key'] = $this->language->get('entry_public_key');
        $data['entry_private_key'] = $this->language->get('entry_private_key');
        $data['entry_success_url'] = $this->language->get('entry_success_url');
        $data['entry_success_url_help'] = $this->language->get('entry_success_url_help');
        $data['entry_fail_url'] = $this->language->get('entry_fail_url');
        $data['entry_fail_url_help'] = $this->language->get('entry_fail_url_help');
        $data['entry_is_clean_cart'] = $this->language->get('entry_is_clean_cart');
        $data['entry_postback_url'] = $this->language->get('entry_postback_url');

		$queryArgs = [];

		$catalog_url = new Url(HTTP_SERVER);

        $data['help_success_url'] = $this->language->get('help_success_url') . $catalog_url->link('extension/novapay/payment/novapay.success', $queryArgs, true);
        $data['help_fail_url'] = $this->language->get('help_fail_url') . $catalog_url->link('extension/novapay/payment/novapay.failed', $queryArgs, true);
        $data['help_postback_url'] = $catalog_url->link('extension/novapay/payment/novapay.postBack', '', true);

        $data['text_test_mode'] = $this->language->get('text_test_mode');
        $data['entry_is_test_mode'] = $this->language->get('is_test_mode');
        $data['entry_is_test_mode_help'] = $this->language->get('entry_is_test_mode_help');
        $data['entry_is_log'] = $this->language->get('is_log');
        $data['entry_is_log_help'] = $this->language->get('entry_is_log_help');
        $data['entry_is_hold'] = $this->language->get('entry_is_hold');
        $data['button_save'] = $this->language->get('button_save');
        $data['button_cancel'] = $this->language->get('button_cancel');
        $data['tab_general'] = $this->language->get('tab_general');

        $data['entry_order_status_Payment_Created'] = $this->language->get('entry_order_status_Payment_Create');
        $data['entry_order_status_Payment_Expired'] = $this->language->get('entry_order_status_Payment_Expired');
        $data['entry_order_status_Payment_Processing'] = $this->language->get('entry_order_status_Payment_Processing');
        $data['entry_order_status_Payment_Holded'] = $this->language->get('entry_order_status_Payment_Holded');
        $data['entry_order_status_Payment_Paid'] = $this->language->get('entry_order_status_Payment_Paid');
        $data['entry_order_status_Payment_Failed'] = $this->language->get('entry_order_status_Payment_Failed');
        $data['entry_order_status_Payment_Voided'] = $this->language->get('entry_order_status_Payment_Voided');

        $this->load->model('localisation/order_status');
        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();


        $data['payment_novapay_payment_status'] = $this->config->get('payment_novapay_payment_status');
        $data['payment_novapay_payment_checkout_sort_order'] = $this->config->get('payment_novapay_payment_checkout_sort_order');
        $data['payment_novapay_payment_merchant_id'] = $this->config->get('payment_novapay_payment_merchant_id');
        $data['payment_novapay_payment_public_key'] = $this->config->get('payment_novapay_payment_public_key');
        $data['payment_novapay_payment_private_key'] = $this->config->get('payment_novapay_payment_private_key');
        $data['payment_novapay_payment_success_url'] = $this->config->get('payment_novapay_payment_success_url') ?? 'extension/payment/novapay_payment/success';
        $data['payment_novapay_payment_fail_url'] = $this->config->get('payment_novapay_payment_fail_url') ?? 'extension/payment/novapay_payment/failed';
        $data['payment_novapay_payment_is_hold'] = $this->config->get('payment_novapay_payment_is_hold');
        $data['payment_novapay_payment_is_test_mode'] = $this->config->get('payment_novapay_payment_is_test_mode');
        $data['payment_novapay_payment_is_log'] = $this->config->get('payment_novapay_payment_is_log');
        $data['payment_novapay_payment_is_clean_cart'] = $this->config->get('payment_novapay_payment_is_clean_cart');

        $data['payment_novapay_payment_Payment_Created_status_id'] = $this->config->get('payment_novapay_payment_Payment_Created_status_id');
        $data['payment_novapay_payment_Payment_Expired_status_id'] = $this->config->get('payment_novapay_payment_Payment_Expired_status_id');
        $data['payment_novapay_payment_Payment_Processing_status_id'] = $this->config->get('payment_novapay_payment_Payment_Processing_status_id');
        $data['payment_novapay_payment_Payment_Holded_status_id'] = $this->config->get('payment_novapay_payment_Payment_Holded_status_id');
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

        if ($this->request->post['payment_novapay_payment_public_key'] && $this->request->post['payment_novapay_payment_private_key']) {
            try {
                $rsa = new \Novapay\Payment\SDK\Security\RSA(
                    'semple data',
                    $this->request->post['payment_novapay_payment_private_key'],
                    $this->request->post['payment_novapay_payment_public_key']
                );
            } catch (\InvalidArgumentException $e) {
                $json['error']['warning'] = $this->language->get('error_key');
            }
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

		$data['cancel_name'] = $this->language->get('cancel_name');
		$data['complete_name'] = $this->language->get('complete_name');

		$data['export_operations_name'] = $this->language->get('export_operations_name');

		$data['order_id'] = $this->request->get['order_id'];
		$data['user_token'] = $this->request->get['user_token'];

		$order = $this->db->query("SELECT * FROM " . DB_PREFIX . "order WHERE order_id = '" . $data['order_id'] . "'");

		$orderNov = $this->db->query("SELECT * FROM " . DB_PREFIX . "novapay_payment WHERE order_id = '" . $data['order_id'] . "' LIMIT 1");
		if ($orderNov->num_rows == 0) {
			return;
		}
		$data['isHold'] = 1 === (int)$orderNov->row['is_hold'];
		$data['novapay_status'] = 0;
		$data['novapay_id'] = $orderNov->row['session_id'] ?? null;

		$data['total'] = round($order->row['total'], 2);

		$data['action_url'] = $this->url->link(
			'extension/novapay/payment/novapay.updateOrder',
			[
				'user_token' =>  $this->session->data['user_token'],
				'order_id' => $this->request->get['order_id'],
			],
			true
		);

		$data['user_token'] = $this->session->data['user_token'];

		return $this->load->view('extension/novapay/payment/novapay_order', $data);
	}

	public function updateOrder()
	{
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
				$this->session->data['error_warning'] = 'Order not found';
				$this->response->redirect(
					$this->url->link(
						$link, '', true
					)
				);
			}

			$this->load->model('sale/order');
			$error = '';

			if ($this->config->get('payment_novapay_payment_is_test_mode')) {
				\Novapay\Payment\SDK\Model\Model::disableLiveMode();
			} else {
				\Novapay\Payment\SDK\Model\Model::enableLiveMode();
			}

			\Novapay\Payment\SDK\Model\Model::setPrivateKey($this->config->get('payment_novapay_payment_private_key'));
			\Novapay\Payment\SDK\Model\Model::setPublicKey($this->config->get('payment_novapay_payment_public_key'));
			\Novapay\Payment\SDK\Model\Model::setMerchantId($this->config->get('payment_novapay_payment_merchant_id'));

			$session = new \Novapay\Payment\SDK\Model\Session();
			$session->id = $orderNovaPay->row['session_id'];

			$order_oc = $this->db->query("SELECT * FROM " . DB_PREFIX . "order WHERE order_id = '" . $orderId . "' LIMIT 1");

			$prefix = DB_PREFIX;
			$date_added = (new DateTime())->format('Y-m-d H:i:s');

			if ($butt == 'novapay-cancel-payment') {

				$payment = new \Novapay\Payment\SDK\Model\Payment();
				$ok = $payment->cancel(\Novapay\Payment\SDK\Model\Model::getMerchantId(), $session->id);

				$this->customLog($payment);

				if (!$ok) {
					$error = $payment->getResponse()->message ?: $this->language->get['cancel_payment'];
					$error = 'NovaPay: ' . addslashes($error);
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, {$order_oc->row['order_status_id']}, 0, '{$error}', '{$date_added}')
SQL;
					$this->db->query($sql);
				} else {
					$this->db->query(
						"UPDATE " . DB_PREFIX . "order SET order_status_id = '"
						. $this->config->get('payment_novapay_payment_Payment_Voided_status_id')
						. "' WHERE order_id = '" . $orderId . "'"
					);
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, {$this->config->get('payment_novapay_payment_Payment_Voided_status_id')}, 0, 'Success', '{$date_added}')
SQL;
					$this->db->query($sql);
				}
			}

			if ($butt == 'novapay-confirm-hold') {
				$payment = new \Novapay\Payment\SDK\Model\Payment();
				$ok = $payment->complete(\Novapay\Payment\SDK\Model\Model::getMerchantId(), $session->id, $this->request->post['amount']);

				$this->customLog($payment);

				if (!$ok) {
					$error = $payment->getResponse()->message ?: $this->language->get['cancel_payment'];
					$error = 'NovaPay: ' . addslashes($error);
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, {$order_oc->row['order_status_id']}, 0, '{$error}', '{$date_added}')
SQL;
					$this->db->query($sql);
				} else {
					$this->db->query(
						"UPDATE " . DB_PREFIX . "order SET order_status_id = '"
						. $this->config->get('payment_novapay_payment_Payment_Holded_status_id')
						. "' WHERE order_id = '" . $orderId . "'"
					);
					$comment = 'Success: Hold confirmed ' . $this->request->post['amount'];
					$sql = <<<SQL
INSERT INTO {$prefix}order_history (order_id, order_status_id, notify, comment, date_added)
VALUES ($orderId, {$this->config->get('payment_novapay_payment_Payment_Holded_status_id')}, 0, '$comment', '{$date_added}')
SQL;
					$this->db->query($sql);
				}
			}

			if ($butt == 'novapay-export-operations') {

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
}
