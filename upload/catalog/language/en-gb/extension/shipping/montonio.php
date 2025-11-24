<?php
// Text
//$_['text_title']       = 'Choose shipping method';
$_['text_title']       = '';
$_['text_montonio']       = 'Montonio';
$_['text_description'] = 'Montonio Shipping Rate';

$_['error_montonio_api']='Shipping method not available for this address.';
$_['error_montonio_credentials']='Montonio API credentials are not configured.';
$_['error_montonio_productweight']='Product Weight is Missing.';
$_['text_parcel_point'] = 'Select pickup point';
$_['text_search_pickuppoint'] = 'Search for a pickuppoint';
$_['shipping_methods_map'] = [
    'unisend - pickupPoint'    => 'Unisend Parcel Locker',
    'venipak - courier'        => 'Venipak Courier',
    'venipak - pickupPoint' => 'Venipak Parcel Locker',
    'omniva - courier'     => 'Omniva Courier',
    'omniva - pickupPoint' => 'Omniva Parcel Locker',
    'dpd - pickupPoint' => 'DPD Parcel Locker',
    'smartpost - pickupPoint' => 'SmartPosti Parcel Locker',
    'smartpost - courier'        => 'SmartPosti Courier',
    // ... и т.д.
];
