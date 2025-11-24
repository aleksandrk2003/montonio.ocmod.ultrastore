<?php class ControllerExtensionModuleMontonio extends Controller {
	
	public function loadshipping()
	{		
		if(isset($_GET['country_id']))
		{
			$country_id=$_GET['country_id'];
		}
		else
		{
			$country_id=(int)$this->config->get('config_country_id');			
		}
		
		if(isset($this->session->data['shipping_address']['zone_id']))
		{
			$zone_id=$this->session->data['shipping_address']['zone_id'];
		}
		else
		{
			$zone_id = (int) $this->config->get('config_zone_id');		
		}
		
		$query_c = $this->db->query("SELECT name,iso_code_2 FROM " . DB_PREFIX . "country WHERE country_id = '" . (int)$country_id . "' AND status = '1'");			
		$address['country']=$query_c->row['name'];			
		$address['iso_code_2']=$query_c->row['iso_code_2'];		
				
		
		$this->load->language('extension/shipping/montonio');

		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "zone_to_geo_zone WHERE geo_zone_id = '" . (int)$this->config->get('shipping_montonio_geo_zone_id') . "' AND country_id = '" . (int)$country_id . "' AND (zone_id = '" . (int)$zone_id . "' OR zone_id = '0')");

		if (!$this->config->get('shipping_montonio_geo_zone_id')) {
			$status = true;
		} elseif ($query->num_rows) {
			$status = true;
		} else {
			$status = false;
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
		$total_length = 0;
		$total_width  = 0;
		$total_height = 0;
		
		foreach ($products as $product) {
			$product_info = $this->model_catalog_product->getProduct($product['product_id']);
			$quantity = $product['quantity'];
			$total_weight += $product['weight'];
				$total_length += ($product_info['length'] * $quantity);
				$total_width  += ($product_info['width']  * $quantity);
				$total_height += ($product_info['height'] * $quantity);
			}
			
			if($this->config->get('shipping_montonio_test'))
			{
				$apiurl='https://sandbox-shipping.montonio.com/api/v2';
			}
			else
			{
				$apiurl='https://shipping.montonio.com/api/v2';
			}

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

			$token = $this->generateMontonioToken();

			if (!$token) {
				$this->load->language('extension/shipping/montonio');
				echo '<div class="alert alert-danger fsz-14">'.$this->language->get('error_montonio_credentials').'</div>';
				return;
			}

			$parcelPayload = json_encode(array(
				'parcels' => array(
					array(
						'weight' => $parcel_weight,
						'height' => $total_height,
						'length' => $total_length,
						'width'  => $total_width,
					)
				)
			), JSON_UNESCAPED_SLASHES);

			if ($parcelPayload === false) {
				$parcelPayload = '{"parcels":[]}';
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
				  CURLOPT_POSTFIELDS =>$parcelPayload,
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
		$maxLength=$this->config->get('shipping_montonio_length');
		$maxWidth=$this->config->get('shipping_montonio_width');
		$maxHeight=$this->config->get('shipping_montonio_height');
		
		
		$shipping_montonio_fee=$this->config->get('shipping_montonio_fee');
		$method_data = array();

		if ($status) {			
				
					if($total_weight>0)			
						{
						
							$apishipping=array();
						
								if (!empty($api_methods['countries']) && is_array($api_methods['countries'])) {
								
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
										foreach($apishipping as $shippingmethod=>$apidata)
										{
											foreach($apidata as $shipname=>$shipprice)
											{
												
												if($shipname=='pickupPoint')
												{
														
														if ($maxLength >=$total_length || $maxWidth >= $total_width || $maxHeight >=$total_height ) 
														{
														
																	$shipprice=$shipprice*$priceweight;
																	$quote_data['montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname] = array(
																		'code'         => 'montonio.montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname,
																		'title'        => $shippingmethod . ' - ' . $shipname,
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
																	$quote_data['montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname] = array(
																		'code'         => 'montonio.montonio_' .$countrycode.'_'.$shippingmethod.'_'.$shipname,
																		'title'        => $shippingmethod . ' - ' . $shipname,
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
		
		
				$shipping_method=$method_data;
				
				echo '<p class="fw-700 dark-text mb-2" >'.$this->language->get('text_montonio').'</p>';
				if(!$shipping_method['error']){
                    foreach($shipping_method['quote'] as $quote)
					{	
						echo  '<div class="form-check"> <label class="form-check-label d-flex align-items-center">
                                <input type="radio" class="form-check-input" name="shipping_method" value="'.$quote['code'].'" title="'.$quote['title'].'" />';
								echo $quote['title'].' - '; echo $quote['text'];
                            echo '</label>
                        </div>';
			       
					}
					echo '
					<div class="form-check-item mt-4" style="border: 0;"><div id="pickup-points" style="padding-left: 0;"></div></div><br>';
				} else {
                    echo '<div class="alert alert-danger fsz-14">'.$shipping_method['error'].'</div>';
                }
		
		
		
	}
	public function index() {
		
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
			$this->load->language('extension/shipping/montonio');
			echo '<div class="alert alert-danger fsz-14">'.$this->language->get('error_montonio_credentials').'</div>';
			return;
		}
			
			if(isset($this->request->get['carrierCode']))
			{
				$carrierCode=$this->request->get['carrierCode'];
			}
			if(isset($this->request->get['countryCode']))
			{
				$countryCode=$this->request->get['countryCode'];
			}
			
			$curl = curl_init();

			curl_setopt_array($curl, array(
			  CURLOPT_URL => $apiurl.'/shipping-methods/pickup-points?carrierCode='.$carrierCode.'&countryCode='.$countryCode,
			  CURLOPT_RETURNTRANSFER => true,
			  CURLOPT_ENCODING => '',
			  CURLOPT_MAXREDIRS => 10,
			  CURLOPT_TIMEOUT => 0,
			  CURLOPT_FOLLOWLOCATION => true,
			  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			  CURLOPT_CUSTOMREQUEST => 'GET',
			  CURLOPT_HTTPHEADER => array(
				'Accept: application/json',
				'Authorization: Bearer '.$token,
				'Cookie: AWSALB=LSZTDlvw4X8wK1CSHsrLXchgCOHyfnGT+INFKcmcFQkhq00HgWfMD3+saYSLup1INBfCwSPBTLjVOz6yn8U7tElx5JuxeRKg1DbzyL7cHsRf4DFc5ihoHhRNYN0v; AWSALBCORS=LSZTDlvw4X8wK1CSHsrLXchgCOHyfnGT+INFKcmcFQkhq00HgWfMD3+saYSLup1INBfCwSPBTLjVOz6yn8U7tElx5JuxeRKg1DbzyL7cHsRf4DFc5ihoHhRNYN0v'
			  ),
			));

			$response = curl_exec($curl);

			curl_close($curl);
			$api_methods = json_decode($response, true);
			if (!empty($api_methods['pickupPoints']) && is_array($api_methods['pickupPoints'])) {
				
				$this->load->language('extension/shipping/montonio');
				echo '<script> 
  					$("#pickuppoint").select2({
    					placeholder: "' . $this->language->get('text_search_pickuppoint') . '",
    					allowClear: true
  					});
				</script>
				<p class="fw-700 dark-text mb-2" style="font-weight: bold;">' . $this->language->get('text_parcel_point') . '</p>
				<div class="form-check p-0">';
				echo '<select id="pickuppoint" name="pickuppoint" onChange="saveshippingmethod();" class="form-control"><option value="" selected>'.$this->language->get('text_select').'</option>';
				foreach($api_methods['pickupPoints'] as $pickupPoints)
				{
						$id=$pickupPoints['id'];
						$name=$pickupPoints['name'].', '.$pickupPoints['streetAddress'].', '.$pickupPoints['locality'].', '.$pickupPoints['postalCode'];
						$selected='';
						if(@$this->session->data['pickupPointsId']==$id){$selected='selected';}
						echo '<option value="'.$id.'_'.$name.'" '.$selected.'>'.$name.'</option>';
					
				}
				echo '</select>';
				echo '</div></div><br>';
			}
	}	
	
	public function updatepickupaddress()	
	{				
	
		if(array_key_exists('pickuppoint',$this->request->post))		
		{									
			$pickuppoint=explode('_',$this->request->post['pickuppoint']);						
			$this->session->data['pickupPointsId'] = $pickuppoint[0];					
			$this->session->data['pickuppointname'] = $pickuppoint[1];					
			$shipping = explode('.', $this->request->post['shipping_method']);
			$title=$this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]]['title'].': '.$pickuppoint[1];					
			$this->session->data['shipping_methods'][$shipping[0]]['quote'][$shipping[1]]['title']=$title;				
		}			
	}

	protected function generateMontonioToken() {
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

	protected function base64UrlEncode($data) {
		$encoded = base64_encode($data);

		if ($encoded === false) {
			return null;
		}

		return rtrim(strtr($encoded, '+/', '-_'), '=');
	}
}		
