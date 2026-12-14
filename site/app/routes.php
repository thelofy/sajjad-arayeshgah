<?php
/** @var Router $router */

// ---------- public ----------
$router->get('/', 'HomeController@index');
$router->get('/services', 'HomeController@services');
$router->get('/barbers', 'HomeController@barbers');
$router->get('/barbers/{slug}', 'HomeController@barber');
$router->get('/lookbook', 'HomeController@lookbook');
$router->get('/club', 'HomeController@club');
$router->post('/club/{id:\d+}', 'AccountController@buyMembership');
$router->get('/gift', 'HomeController@gift');
$router->post('/gift', 'HomeController@giftBuy');
$router->get('/gift/done/{code}', 'HomeController@giftDone');
$router->get('/gift/{code}', 'HomeController@giftView');
$router->get('/faq', 'HomeController@faq');
$router->get('/contact', 'HomeController@contact');
$router->get('/page/{slug}', 'HomeController@page');
$router->get('/sitemap.xml', 'HomeController@sitemap');
$router->get('/offline', 'HomeController@offline');
$router->get('/manifest.webmanifest', 'HomeController@manifest');

// ---------- booking ----------
$router->get('/book', 'BookingController@wizard');
$router->post('/book', 'BookingController@submit');
$router->get('/api/staff', 'BookingController@apiStaff');
$router->get('/api/dates', 'BookingController@apiDates');
$router->get('/api/slots', 'BookingController@apiSlots');
$router->get('/api/free-today', 'BookingController@apiFreeToday');
$router->get('/api/related', 'BookingController@apiRelated');
$router->post('/api/quote', 'BookingController@apiQuote');
$router->get('/booking/done/{code}', 'BookingController@done');
$router->get('/booking/{code}/ics', 'BookingController@ics');
$router->get('/b/{code}/{token}', 'BookingController@manage');
$router->post('/b/{code}/{token}/cancel', 'BookingController@manageCancel');
$router->post('/waitlist/join', 'BookingController@waitlistJoin');
$router->get('/waitlist/{token}', 'BookingController@waitlistOffer');
$router->post('/waitlist/{token}', 'BookingController@waitlistClaim');
$router->get('/review/{code}/{token}', 'BookingController@review');
$router->post('/review/{code}/{token}', 'BookingController@reviewSave');

// ---------- shop ----------
$router->get('/shop', 'ShopController@index');
$router->get('/shop/quiz', 'ShopController@quiz');
$router->get('/product/{slug}', 'ShopController@product');
$router->get('/cart', 'ShopController@cart');
$router->post('/cart/add', 'ShopController@add');
$router->post('/cart/update', 'ShopController@update');
$router->post('/cart/coupon', 'ShopController@coupon');
$router->get('/checkout', 'ShopController@checkout');
$router->post('/checkout', 'ShopController@placeOrder');
$router->get('/rx/{token}', 'ShopController@prescription');
$router->get('/c/{token}', 'ShopController@chair');
$router->post('/c/{token}', 'ShopController@chairAdd');

// ---------- payment ----------
$router->post('/pay/booking/{code}', 'PayController@booking');
$router->post('/pay/order/{code}', 'PayController@order');
$router->get('/payment/callback', 'PayController@callback');
$router->get('/payment/mock', 'PayController@mock');

// ---------- customer auth & account ----------
$router->get('/login', 'AuthController@login');
$router->post('/auth/send', 'AuthController@send');
$router->post('/auth/verify', 'AuthController@verify');
$router->post('/logout', 'AuthController@logout');
$router->get('/account', 'AccountController@index');
$router->get('/account/bookings', 'AccountController@bookings');
$router->get('/account/bookings/{code}', 'AccountController@booking');
$router->post('/account/bookings/{code}/cancel', 'AccountController@cancel');
$router->get('/account/bookings/{code}/move', 'AccountController@move');
$router->post('/account/bookings/{code}/move', 'AccountController@moveSave');
$router->get('/account/orders', 'AccountController@orders');
$router->get('/account/orders/{code}', 'AccountController@order');
$router->get('/account/wallet', 'AccountController@wallet');
$router->post('/account/wallet/topup', 'AccountController@topup');
$router->post('/account/gift', 'AccountController@redeemGift');
$router->get('/account/club', 'AccountController@club');
$router->get('/account/style', 'AccountController@style');
$router->get('/account/profile', 'AccountController@profile');
$router->post('/account/profile', 'AccountController@profileSave');

// ---------- admin ----------
$router->get('/admin', 'AdminController@dashboard');
$router->get('/admin/login', 'AdminAuthController@login');
$router->post('/admin/login', 'AdminAuthController@doLogin');
$router->post('/admin/login/2fa', 'AdminAuthController@verify2fa');
$router->post('/admin/logout', 'AdminAuthController@logout');

$router->get('/admin/calendar', 'AdminBookingController@calendar');
$router->get('/admin/bookings', 'AdminBookingController@index');
$router->get('/admin/bookings/new', 'AdminBookingController@create');
$router->post('/admin/bookings/new', 'AdminBookingController@store');
$router->get('/admin/bookings/{id:\d+}', 'AdminBookingController@show');
$router->post('/admin/bookings/{id:\d+}/status', 'AdminBookingController@status');
$router->post('/admin/bookings/{id:\d+}/move', 'AdminBookingController@move');
$router->post('/admin/bookings/{id:\d+}/note', 'AdminBookingController@note');
$router->post('/admin/bookings/{id:\d+}/complete', 'AdminBookingController@complete');
$router->get('/admin/api/slots', 'AdminBookingController@apiSlots');
$router->get('/admin/api/customer', 'AdminBookingController@apiCustomer');
$router->get('/admin/waitlist', 'AdminBookingController@waitlist');

$router->get('/admin/customers', 'AdminCustomerController@index');
$router->get('/admin/customers/{id:\d+}', 'AdminCustomerController@show');
$router->post('/admin/customers/{id:\d+}', 'AdminCustomerController@update');
$router->post('/admin/customers/{id:\d+}/wallet', 'AdminCustomerController@wallet');
$router->post('/admin/customers/{id:\d+}/sms', 'AdminCustomerController@sms');
$router->post('/admin/customers/{id:\d+}/style', 'AdminCustomerController@style');
$router->get('/admin/customers/export', 'AdminCustomerController@export');

$router->any('/admin/services', 'AdminCatalogController@services');
$router->any('/admin/services/{id:\d+}', 'AdminCatalogController@service');
$router->any('/admin/services/new', 'AdminCatalogController@service');
$router->post('/admin/service-categories', 'AdminCatalogController@categories');
$router->any('/admin/staff', 'AdminCatalogController@staffList');
$router->any('/admin/staff/new', 'AdminCatalogController@staff');
$router->any('/admin/staff/{id:\d+}', 'AdminCatalogController@staff');
$router->post('/admin/staff/{id:\d+}/hours', 'AdminCatalogController@hours');
$router->post('/admin/staff/{id:\d+}/timeoff', 'AdminCatalogController@timeoff');
$router->any('/admin/holidays', 'AdminCatalogController@holidays');
$router->any('/admin/offpeak', 'AdminCatalogController@offpeak');

$router->any('/admin/products', 'AdminShopController@products');
$router->any('/admin/products/new', 'AdminShopController@product');
$router->any('/admin/products/{id:\d+}', 'AdminShopController@product');
$router->any('/admin/product-categories', 'AdminShopController@categories');
$router->get('/admin/orders', 'AdminShopController@orders');
$router->any('/admin/orders/{id:\d+}', 'AdminShopController@order');
$router->any('/admin/coupons', 'AdminShopController@coupons');
$router->any('/admin/giftcards', 'AdminShopController@giftcards');
$router->any('/admin/memberships', 'AdminShopController@memberships');
$router->any('/admin/chairs', 'AdminShopController@chairs');

$router->any('/admin/reviews', 'AdminContentController@reviews');
$router->any('/admin/gallery', 'AdminContentController@gallery');
$router->any('/admin/pages', 'AdminContentController@pages');
$router->any('/admin/faqs', 'AdminContentController@faqs');

$router->get('/admin/reports', 'AdminReportController@index');
$router->get('/admin/reports/export', 'AdminReportController@export');
$router->any('/admin/commissions', 'AdminReportController@commissions');
$router->get('/admin/payments', 'AdminReportController@payments');
$router->get('/admin/logs', 'AdminReportController@logs');

$router->any('/admin/sms', 'AdminSettingsController@sms');
$router->any('/admin/settings', 'AdminSettingsController@settings');
$router->any('/admin/users', 'AdminSettingsController@users');
$router->any('/admin/profile', 'AdminSettingsController@profile');
$router->get('/admin/backup', 'AdminSettingsController@backup');
$router->post('/admin/cron', 'AdminSettingsController@runCron');
