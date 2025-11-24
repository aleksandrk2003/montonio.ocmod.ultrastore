<?php
class ControllerExtensionShippingMontonio extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/shipping/montonio');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_setting_setting->editSetting('shipping_montonio', $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping', true));
		}

		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}
		if (isset($this->error['key'])) {
			$data['error_key'] = $this->error['key'];
		} else {
			$data['error_key'] = '';
		}
		if (isset($this->error['secret'])) {
			$data['error_secret'] = $this->error['secret'];
		} else {
			$data['error_secret'] = '';
		}
		

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/shipping/montonio', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['action'] = $this->url->link('extension/shipping/montonio', 'user_token=' . $this->session->data['user_token'], true);

		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=shipping', true);
		
		if (isset($this->request->post['shipping_montonio_key'])) {
			$data['shipping_montonio_key'] = $this->request->post['shipping_montonio_key'];
		} else {
			$data['shipping_montonio_key'] = $this->config->get('shipping_montonio_key');
		}
		
		if (isset($this->request->post['shipping_montonio_secret'])) {
			$data['shipping_montonio_secret'] = $this->request->post['shipping_montonio_secret'];
		} else {
			$data['shipping_montonio_secret'] = $this->config->get('shipping_montonio_secret');
		}
		
		if (isset($this->request->post['shipping_montonio_test'])) {
			$data['shipping_montonio_test'] = $this->request->post['shipping_montonio_test'];
		} else {
			$data['shipping_montonio_test'] = $this->config->get('shipping_montonio_test');
		}
		
		if (isset($this->request->post['shipping_montonio_maxweight'])) {
			$data['shipping_montonio_maxweight'] = $this->request->post['shipping_montonio_maxweight'];
		} else {
			$data['shipping_montonio_maxweight'] = $this->config->get('shipping_montonio_maxweight');
		}
		
		if (isset($this->request->post['shipping_montonio_length'])) {
			$data['shipping_montonio_length'] = $this->request->post['shipping_montonio_length'];
		} else {
			$data['shipping_montonio_length'] = $this->config->get('shipping_montonio_length');
		}

		if (isset($this->request->post['shipping_montonio_width'])) {
			$data['shipping_montonio_width'] = $this->request->post['shipping_montonio_width'];
		} else {
			$data['shipping_montonio_width'] = $this->config->get('shipping_montonio_width');
		}

		if (isset($this->request->post['shipping_montonio_height'])) {
			$data['shipping_montonio_height'] = $this->request->post['shipping_montonio_height'];
		} else {
			$data['shipping_montonio_height'] = $this->config->get('shipping_montonio_height');
		}
		
		if (isset($this->request->post['shipping_montonio_cost'])) {
			$data['shipping_montonio_cost'] = $this->request->post['shipping_montonio_cost'];
		} else {
			$data['shipping_montonio_cost'] = $this->config->get('shipping_montonio_cost');
		}

		if (isset($this->request->post['shipping_montonio_tax_class_id'])) {
			$data['shipping_montonio_tax_class_id'] = $this->request->post['shipping_montonio_tax_class_id'];
		} else {
			$data['shipping_montonio_tax_class_id'] = $this->config->get('shipping_montonio_tax_class_id');
		}

		$this->load->model('localisation/tax_class');

		$data['tax_classes'] = $this->model_localisation_tax_class->getTaxClasses();

		if (isset($this->request->post['shipping_montonio_geo_zone_id'])) {
			$data['shipping_montonio_geo_zone_id'] = $this->request->post['shipping_montonio_geo_zone_id'];
		} else {
			$data['shipping_montonio_geo_zone_id'] = $this->config->get('shipping_montonio_geo_zone_id');
		}

		$this->load->model('localisation/geo_zone');

		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

		if (isset($this->request->post['shipping_montonio_status'])) {
			$data['shipping_montonio_status'] = $this->request->post['shipping_montonio_status'];
		} else {
			$data['shipping_montonio_status'] = $this->config->get('shipping_montonio_status');
		}

		if (isset($this->request->post['shipping_montonio_sort_order'])) {
			$data['shipping_montonio_sort_order'] = $this->request->post['shipping_montonio_sort_order'];
		} else {
			$data['shipping_montonio_sort_order'] = $this->config->get('shipping_montonio_sort_order');
		}
		
		//
		if (isset($this->request->post['shipping_montonio_name'])) {
			$data['shipping_montonio_name'] = $this->request->post['shipping_montonio_name'];
		} else {
			$data['shipping_montonio_name'] = $this->config->get('shipping_montonio_name');
		}
		
		if (isset($this->request->post['shipping_montonio_companyname'])) {
			$data['shipping_montonio_companyname'] = $this->request->post['shipping_montonio_companyname'];
		} else {
			$data['shipping_montonio_companyname'] = $this->config->get('shipping_montonio_companyname');
		}
		
		if (isset($this->request->post['shipping_montonio_email'])) {
			$data['shipping_montonio_email'] = $this->request->post['shipping_montonio_email'];
		} else {
			$data['shipping_montonio_email'] = $this->config->get('shipping_montonio_email');
		}

		if (isset($this->request->post['shipping_montonio_phonecountrycode'])) {
			$data['shipping_montonio_phonecountrycode'] = $this->request->post['shipping_montonio_phonecountrycode'];
		} else {
			$data['shipping_montonio_phonecountrycode'] = $this->config->get('shipping_montonio_phonecountrycode');
		}
		
		if (isset($this->request->post['shipping_montonio_phonenumber'])) {
			$data['shipping_montonio_phonenumber'] = $this->request->post['shipping_montonio_phonenumber'];
		} else {
			$data['shipping_montonio_phonenumber'] = $this->config->get('shipping_montonio_phonenumber');
		}
		
		if (isset($this->request->post['shipping_montonio_streetaddress'])) {
			$data['shipping_montonio_streetaddress'] = $this->request->post['shipping_montonio_streetaddress'];
		} else {
			$data['shipping_montonio_streetaddress'] = $this->config->get('shipping_montonio_streetaddress');
		}
		
		if (isset($this->request->post['shipping_montonio_locality'])) {
			$data['shipping_montonio_locality'] = $this->request->post['shipping_montonio_locality'];
		} else {
			$data['shipping_montonio_locality'] = $this->config->get('shipping_montonio_locality');
		}
		
		if (isset($this->request->post['shipping_montonio_postalcode'])) {
			$data['shipping_montonio_postalcode'] = $this->request->post['shipping_montonio_postalcode'];
		} else {
			$data['shipping_montonio_postalcode'] = $this->config->get('shipping_montonio_postalcode');
		}
		
		if (isset($this->request->post['shipping_montonio_country'])) {
			$data['shipping_montonio_country'] = $this->request->post['shipping_montonio_country'];
		} else {
			$data['shipping_montonio_country'] = $this->config->get('shipping_montonio_country');
		}
		
		if (isset($this->request->post['shipping_montonio_region'])) {
			$data['shipping_montonio_region'] = $this->request->post['shipping_montonio_region'];
		} else {
			$data['shipping_montonio_region'] = $this->config->get('shipping_montonio_region');
		}
		
		//shipping fee
		
			if (isset($this->request->post['shipping_montonio_fee'])) {
				$data['shipping_montonio_fee'] = $this->request->post['shipping_montonio_fee'];
			} else {
				$data['shipping_montonio_fee'] = $this->config->get('shipping_montonio_fee');
			}
		//shipping fee
		
		$this->load->model('localisation/country');

		$data['countries'] = $this->model_localisation_country->getCountries();
		
		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/shipping/montonio', $data));
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/shipping/montonio')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}
		
		if (!$this->request->post['shipping_montonio_key']) {
			$this->error['key'] = $this->language->get('error_key');
		}
		
		if (!$this->request->post['shipping_montonio_key']) {
			$this->error['secret'] = $this->language->get('error_secret');
		}
		

		return !$this->error;
	}
}