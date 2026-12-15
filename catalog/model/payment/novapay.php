<?php

namespace Opencart\Catalog\Model\Extension\Novapay\Payment;

class Novapay extends \Opencart\System\Engine\Model
{


	public function getMethods(array $address): array
	{
		$this->load->language('extension/novapay/payment/novapay');

		$option_data['novapay'] = [
			'code' => 'novapay.novapay',
			'name' => $this->language->get('text_content')
		];

		$method_data = [
			'code' => 'novapay',
			'name' => $this->language->get('heading_title'),
			'option' => $option_data,
			'terms' => '',
			'sort_order' => (int)$this->config->get('payment_novapay_payment_checkout_sort_order')
		];

		return $method_data;
	}


	public function getData(): array
	{
		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "setting WHERE code = 'payment_novapay'");
		return $query->rows;
	}

	public function getModuleData(): array
	{
		// Add your custom data retrieval logic here
		return [];
	}
}
