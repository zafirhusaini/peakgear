<?php
namespace App\Controllers;

class Guide extends Site
{
    public const PAGES = [
        'gear-guide'=>'Pack for the trail', 'how-it-works'=>'How it works', 'about'=>'About PeakGear Rent', 'contact'=>'Contact',
        'faq'=>'Frequently asked questions', 'rental-policy'=>'Rental policy',
        'privacy'=>'Privacy policy', 'terms'=>'Terms & conditions',
    ];

    public function show(string $slug)
    {
        $email = filter_var(env('contact.email', ''), FILTER_VALIDATE_EMAIL) ?: 'customerservice@peakgear.com';
        return $this->page(self::PAGES[$slug], 'guide', compact('slug','email'));
    }
}
