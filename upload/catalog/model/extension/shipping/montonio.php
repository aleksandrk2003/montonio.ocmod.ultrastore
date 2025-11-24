<?php class ModelExtensionShippingMontonio extends Model {
	function getQuote($address) {		
			
		if(empty($address['country_id']))		
		{			
			$address['country_id']=(int)$this->config->get('config_country_id');			
			$query_c = $this->db->query("SELECT name,iso_code_2 FROM " . DB_PREFIX . "country WHERE country_id = '" . (int)$address['country_id'] . "' AND status = '1'");			
			$address['country']=$query_c->row['name'];			
			$address['iso_code_2']=$query_c->row['iso_code_2'];		
		}		
		
		if(empty($address['zone_id']))
		{
				$address['zone_id']=(int)$this->config->get('config_zone_id');
		}
		
		$this->load->language('extension/shipping/montonio');

		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone_to_geo_zone WHERE geo_zone_id = '" . (int)$this->config->get('shipping_montonio_geo_zone_id') . "' AND country_id = '" . (int)$address['country_id'] . "' AND (zone_id = '" . (int)$address['zone_id'] . "' OR zone_id = '0')");

		if (!$this->config->get('shipping_montonio_geo_zone_id')) {
			$status = true;
		} elseif ($query->num_rows) {
			$status = true;
		} else {
			$status = false;
		}
		
		if(!isset($address['country'])){
		    $query_c = $this->db->query("SELECT name,iso_code_2 FROM " . DB_PREFIX . "country WHERE country_id = '" . (int)$address['country_id'] . "' AND status = '1'");			
			$address['country']=$query_c->row['name'];	
		}
		
	
		
				//api call
			if($address['country']=='Estonia'){$countrycode='EE';}
			else if($address['country']=='Lithuania'){$countrycode='LT';}
			else if($address['country']=='Latvia'){$countrycode='LV';} 
			else if($address['country']=='Finland'){$countrycode='FI';}
			else if($address['country']=='Sweden'){$countrycode='SE';}
			else{
				$countrycode=$address['iso_code_2'];
			}
			$this->load->model('catalog/product');

			$products = $this->cart->getProducts();

			$total_weight = 0;
			$max_length_cm = 0;
			$max_width_cm  = 0;
			$max_height_cm = 0;
			
			foreach ($products as $product) {
				$product_info = $this->model_catalog_product->getProduct($product['product_id']);
				$total_weight += $product['weight'];
				$max_length_cm = max($max_length_cm, (float)$product_info['length']);
				$max_width_cm  = max($max_width_cm, (float)$product_info['width']);
				$max_height_cm = max($max_height_cm, (float)$product_info['height']);
			}

			// Convert dimensions from centimetres (stored in catalog) to metres for API payload
			$parcel_length = $max_length_cm > 0 ? $max_length_cm / 100 : 0;
			$parcel_width  = $max_width_cm > 0 ? $max_width_cm / 100 : 0;
			$parcel_height = $max_height_cm > 0 ? $max_height_cm / 100 : 0;

			$shipping_montonio_maxweight = (float)$this->config->get('shipping_montonio_maxweight');
			$priceweight = 1;
			if ($shipping_montonio_maxweight > 0) {
				$priceweight = ceil($total_weight / $shipping_montonio_maxweight);
				if ($priceweight < 1) {
					$priceweight = 1;
				}
			}

			$parcel_weight = $total_weight;
			if ($shipping_montonio_maxweight > 0 && $total_weight > $shipping_montonio_maxweight) {
				$parcel_weight = $shipping_montonio_maxweight;
			}
			
			if($this->config->get('shipping_montonio_test'))
			{
				$apiurl='https://sandbox-shipping.montonio.com/api/v2';
			}
			else
			{
				$apiurl='https://shipping.montonio.com/api/v2';
			}

			$token = $this->generateMontonioToken();

			if (!$token) {
				return array(
					'code'       => 'montonio',
					'title'      => $this->language->get('text_title'),
					'quote'      => [],
					'sort_order' => $this->config->get('shipping_montonio_sort_order'),
					'error'      => $this->language->get('error_montonio_credentials'),
				);
			}
			
			$curl = curl_init();

			curl_setopt_array($curl, array(
			  CURLOPT_URL => $apiurl.'/shipping-methods/filter-by-parcels?destination='.$countrycode,
			  CURLOPT_RETURNTRANSFER => true,
			  CURLOPT_ENCODING => '',
			  CURLOPT_MAXREDIRS => 10,
			  CURLOPT_TIMEOUT => 0,
			  CURLOPT_FOLLOWLOCATION => true,
			  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			  CURLOPT_CUSTOMREQUEST => 'POST',
			  CURLOPT_POSTFIELDS => json_encode(array(
				'parcels' => array(
					array(
						'weight' => $parcel_weight,
						'height' => $parcel_height,
						'length' => $parcel_length,
						'width'  => $parcel_width,
					)
				)
			)),
			  CURLOPT_HTTPHEADER => array(
				'Content-Type: application/json',
				'Authorization: Bearer '.$token,
				'Cookie: AWSALB=pKVLOA5N6KxacnHQe5be9AUeQeTXGO314/4sxRqH8QP3gTMgdm1z7Pj+q6hsg9Mv8+LpnR11qkUs8LYzZgVwqhhluJqW2Bsb9/hGZ+X7N+69uUK6sJBmPzQSrCzr; AWSALBCORS=pKVLOA5N6KxacnHQe5be9AUeQeTXGO314/4sxRqH8QP3gTMgdm1z7Pj+q6hsg9Mv8+LpnR11qkUs8LYzZgVwqhhluJqW2Bsb9/hGZ+X7N+69uUK6sJBmPzQSrCzr'
			  ),
			));

			$response = curl_exec($curl);

			curl_close($curl);
			$api_methods = json_decode($response, true);
			
		//api call
		$maxLengthSetting = (float)$this->config->get('shipping_montonio_length');
		$maxWidthSetting = (float)$this->config->get('shipping_montonio_width');
		$maxHeightSetting = (float)$this->config->get('shipping_montonio_height');

		$maxLength = $maxLengthSetting > 0 ? $maxLengthSetting / 100 : 0.59;
		$maxWidth  = $maxWidthSetting > 0 ? $maxWidthSetting / 100 : 0.34;
		$maxHeight = $maxHeightSetting > 0 ? $maxHeightSetting / 100 : 0.34;
		
		
		$shipping_montonio_fee=$this->config->get('shipping_montonio_fee');
		$method_data = array();

		if ($status) 
			{			
						if($total_weight>0)			
						{
						
							$apishipping=array();
							
							if (!empty($api_methods['countries']) && is_array($api_methods['countries'])) 
							{
								
								 $quote_data = array();
								 foreach ($api_methods['countries'] as $carriers) {
										
										foreach($carriers['carriers'] as $shipping)
										{
											foreach($shipping['shippingMethods'] as  $shippingMethods)
											{
												$apishipping[$shipping['carrierCode']][$shippingMethods['type']]=$shipping_montonio_fee[$shipping['carrierCode']][$countrycode][$shippingMethods['type']];
											}
										}
								 }
								 if($apishipping)
								 {
								 		$this->load->language('extension/shipping/montonio');
										$map = $this->language->get('shipping_methods_map');
										foreach($apishipping as $shippingmethod=>$apidata)
										{
											foreach($apidata as $shipname=>$shipprice)
											{
												// Исключаем Venipak и Omniva Courier
        										if (
            										($shippingmethod === 'venipak' && $shipname === 'courier') ||
            										($shippingmethod === 'omniva' && $shipname === 'courier')
        										) {
            										continue; // пропускаем — не добавляем в список
        										}
												
												if($shipname=='pickupPoint')
												{
														
														$fits_dimensions = true;

														if ($maxLength > 0 && $parcel_length > $maxLength) {
															$fits_dimensions = false;
														}

														if ($maxWidth > 0 && $parcel_width > $maxWidth) {
															$fits_dimensions = false;
														}

														if ($maxHeight > 0 && $parcel_height > $maxHeight) {
															$fits_dimensions = false;
														}

														if ($fits_dimensions) 
														{
														
																	$shipprice=$shipprice*$priceweight;
																	$key = $shippingmethod . ' - ' . $shipname;
																	$title = isset($map[$key]) ? $map[$key] : $key;
																	$quote_data['montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname] = array(
																		'code'         => 'montonio.montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname,
																		#'title'        => $shippingmethod . ' - ' . $shipname,
																		'title' => $title,
																		'cost'         => $shipprice, 
																		'tax_class_id' => $this->config->get('shipping_montonio_tax_class_id'),
																		'text'         => $this->currency->format(
																			$this->tax->calculate($shipprice, $this->config->get('shipping_montonio_tax_class_id'), $this->config->get('config_tax')),
																			$this->session->data['currency']
																		)
																	);
														
														}
														
												}
												else
												{
														$shipprice=$shipprice*$priceweight;
														$key = $shippingmethod . ' - ' . $shipname;
														$title = isset($map[$key]) ? $map[$key] : $key;
																	$quote_data['montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname] = array(
																		'code'         => 'montonio.montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname,
																		#'title'        => $shippingmethod . ' - ' . $shipname,
																		'title' => $title,
																		'cost'         => $shipprice, 
																		'tax_class_id' => $this->config->get('shipping_montonio_tax_class_id'),
																		'text'         => $this->currency->format(
																			$this->tax->calculate($shipprice, $this->config->get('shipping_montonio_tax_class_id'), $this->config->get('config_tax')),
																			$this->session->data['currency']
																		)
																	);
													
												}
											}
										}		
										
										 $method_data = array(
										'code'       => 'montonio',
										'title'      => $this->language->get('text_title'),
										'quote'      => $quote_data,
										'sort_order' => $this->config->get('shipping_montonio_sort_order'),
										'error'      => false
										);
										
								 }
								 else
								 {
									 
									 $method_data = array(
										'code'       => 'montonio',
										'title'      => $this->language->get('text_title'),
										'quote'      => [],
										'sort_order' => $this->config->get('shipping_montonio_sort_order'),
										'error'      => $this->language->get('error_montonio_api'),
									);
									 
								 }
								 
						}
						else
						{
									 $method_data = array(
										'code'       => 'montonio',
										'title'      => $this->language->get('text_title'),
										'quote'      => [],
										'sort_order' => $this->config->get('shipping_montonio_sort_order'),
										'error'      => $this->language->get('error_montonio_api'),
									);
						}
					}				
					else		
					{								
						$method_data = array(										
						'code'       => 'montonio',										
						'title'      => $this->language->get('text_title'),										
						'quote'      => [],										
						'sort_order' => $this->config->get('shipping_montonio_sort_order'),
						'error'      => $this->language->get('error_montonio_productweight'),
						);					
					}
		}
	  
		return $method_data;
	}

	private function generateMontonioToken() {
		$accessKey = trim((string)$this->config->get('shipping_montonio_key'));
		$secretKey = trim((string)$this->config->get('shipping_montonio_secret'));

		if (!$accessKey || !$secretKey) {
			return null;
		}

		$header = array(
			'typ' => 'JWT',
			'alg' => 'HS256',
		);

		$payload = array(
			'accessKey' => $accessKey,
			'iat'       => time(),
			'exp'       => time() + 3600,
		);

		$headerJson = json_encode($header, JSON_UNESCAPED_SLASHES);
		$payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);

		if ($headerJson === false || $payloadJson === false) {
			return null;
		}

		$headerEncoded = $this->base64UrlEncode($headerJson);
		$payloadEncoded = $this->base64UrlEncode($payloadJson);

		if ($headerEncoded === null || $payloadEncoded === null) {
			return null;
		}

		$signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $secretKey, true);
		$signatureEncoded = $this->base64UrlEncode($signature);

		if ($signatureEncoded === null) {
			return null;
		}

		return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
	}

	private function base64UrlEncode($data) {
		$encoded = base64_encode($data);

		if ($encoded === false) {
			return null;
		}

		return rtrim(strtr($encoded, '+/', '-_'), '=');
	}
}
