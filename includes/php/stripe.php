<?php
require_once __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2));
$dotenv->load();
$dotenv->required('STRIPE_SECRET_KEY')->notEmpty();

$stripe = new \Stripe\StripeClient($_ENV['STRIPE_SECRET_KEY']);