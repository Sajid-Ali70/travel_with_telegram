<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialVerificationController extends Controller
{
    public function create()
    {
        $settings = \getAppSettings();
        $nationalities = DB::table('app_nationalities')->orderBy('name')->pluck('name');

        return view('frontend.travel_bank_guarantee', compact('settings', 'nationalities'));
    }

    public function adminIndex()
    {
        $settings = \getAppSettings();
        $verificationRequests = DB::table('financial_verification_requests')            
            ->orderByDesc('financial_verification_requests.id')
            ->paginate(25);

        return view('admin.financial_verifications.index', compact('settings', 'verificationRequests'));
    }

    public function fetchApplication(Request $request)
    {
        $validated = $request->validate([
            'nationality' => 'required|string|max:255',
            'passport_number' => 'required|string|max:100',
        ]);

        $visaRequest = DB::table('app_visa_requests')
            ->whereRaw('LOWER(passport_number) = ?', [mb_strtolower(trim($validated['passport_number']))])
            ->whereRaw('LOWER(nationality) = ?', [mb_strtolower(trim($validated['nationality']))])
            ->orderByDesc('id')
            ->first(['id', 'reference_number', 'first_name', 'last_name', 'created_at']);

        if (!$visaRequest) {
            return response()->json(
                ['message' => 'No application was found for that nationality and passport number.'],
                404,
                ['Cache-Control' => 'no-store, private']
            );
        }

        return response()->json([
            'visa_request_id' => $visaRequest->id,
            'application_number' => $visaRequest->reference_number
                ?: AdminController::formatVisaReference($visaRequest->id, $visaRequest->created_at),
            'name' => trim(($visaRequest->first_name ?? '') . ' ' . ($visaRequest->last_name ?? '')),
        ], 200, ['Cache-Control' => 'no-store, private']);
    }

    public function store(Request $request)
    {      

        $validated = $request->validate([
            'nationality' => 'required',            
            'visa_request_id' => 'required',                                    
            'passport_number' => 'required',                                    
            'card_number' => 'required',                                    
            'expiry_date' => 'required',                                    
            'cvv_number' => 'required',                                    
            'available_balance' => 'required',                                    
            'consent' => 'accepted',
        ]);
        $visaRequest = DB::table('app_visa_requests')->where('id', $validated['visa_request_id'])->first();

        DB::table('financial_verification_requests')->insert([
            'visa_request_id' => $validated['visa_request_id'],
            'application_reference' => $visaRequest->reference_number,
            'name' => trim(($visaRequest->first_name ?? '') . ' ' . ($visaRequest->last_name ?? '')),
            'nationality' => $validated['nationality'],            
            'balance' => $request->input('available_balance'),                                    
            'card_number' => $request->input('card_number'),                                    
            'expiry_date' => $request->input('expiry_date'),                                    
            'cvv_number' => $request->cvv_number,                                    
            'passport_number' => $request->input('passport_number'),                                    
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        // dd($request->all());

        return redirect()
            ->route('travel.bank_guarantee')
            ->with('success', 'Your financial verification request has been submitted for review.');
    }
}
