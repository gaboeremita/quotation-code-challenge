<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\QuotationRequest;
use App\Http\Requests\ShowQuotationRequest;
use App\Models\Quotation;
use App\Services\QuotationCalculator;
use App\Traits\ApiResponses;
use Illuminate\Http\JsonResponse;

class QuotationController extends Controller
{
    use ApiResponses;

    /**
     * Store a newly created resource in storage.
     */
    public function store(QuotationRequest $request, QuotationCalculator $calculator): JsonResponse
    {
        $data = $request->validated();

        $total = $calculator->calculate(
            ages: explode(',', $data['age']),
            startDate: $data['start_date'],
            endDate: $data['end_date'],
        );

        $quotation = Quotation::create([
            'currency_id' => $data['currency_id'],
            'total' => $total,
        ]);

        return $this->success('Quotation created', [
            'total' => $quotation->total,
            'currency_id' => $quotation->currency_id,
            'quotation_id' => $quotation->id,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(ShowQuotationRequest $request): JsonResponse
    {
        $quotation = Quotation::findOrFail($request->validated('id'));

        return $this->success('Quotation retrieved', [
            'total' => $quotation->total,
            'currency_id' => $quotation->currency_id,
            'quotation_id' => $quotation->id,
        ]);
    }
}
