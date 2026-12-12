<?php

namespace App\Services\Quote;

use App\Domain\CompanyProduct\CompanyProductRepository;
use App\Events\QuoteOfferCreated;
use App\Models\Quote;
use App\Models\QuoteOffer;
use App\Repositories\Quote\QuoteOfferRepository;

class QuoteEngine
{
    public function __construct(
        protected PremiumCalculator $premiumCalculator,
        protected QuoteOfferRepository $offerRepository,
        protected CompanyProductRepository $companyProductRepository,
    ) {}

    /**
     * @return array<int, QuoteOffer>
     */
    public function generateOffers(Quote $quote): array
    {
        $companyProducts = $this->companyProductRepository
            ->getActiveByInsuranceProduct(
                $quote->insurance_product_id,
                $quote->tenant_id
            );

        if ($companyProducts->isEmpty()) {
            return [];
        }

        $offers = [];

        foreach ($companyProducts as $companyProduct) {
            $premium = $this->premiumCalculator->calculate(
                $quote,
                $companyProduct
            );

            $offer = $this->offerRepository->findOrCreate(
                $quote,
                $companyProduct,
                $premium
            );

            if ($offer->wasRecentlyCreated) {
                QuoteOfferCreated::dispatch($offer);
            }

            $offers[] = $offer;
        }

        return $offers;
    }
}