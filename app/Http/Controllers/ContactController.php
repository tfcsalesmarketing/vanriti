<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index()
    {
        return view('storefront.contact.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'mobile' => 'nullable|string|max:255',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|min:10',
        ]);

        ContactMessage::create([
            ...$validated,
            'status' => 'new',
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'title' => 'Enquiry Received!',
                'message' => 'Thank you for contacting ' . store_name() . '. Our team has received your message and will get back to you within 1 business day.',
            ]);
        }

        return back()->with('success', 'Thanks, we\'ll get back to you within 1 business day.');
    }
}
