<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketingContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketingContactController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $contacts = MarketingContact::query()
            ->when($q !== '', fn ($qry) => $qry->where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('tags', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.marketing-contacts.index', compact('contacts', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|unique:marketing_contacts,phone',
            'email' => 'nullable|email|max:150',
            'tags' => 'nullable|string|max:255',
        ]);

        $validated['phone'] = $this->normalizePhone($validated['phone']);
        $validated['source'] = 'manual';
        $validated['is_subscribed'] = $request->boolean('is_subscribed', true);

        MarketingContact::updateOrCreate(['phone' => $validated['phone']], $validated);

        return back()->with('success', 'Marketing contact saved.');
    }

    public function update(Request $request, MarketingContact $marketingContact): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|unique:marketing_contacts,phone,' . $marketingContact->id,
            'email' => 'nullable|email|max:150',
            'tags' => 'nullable|string|max:255',
        ]);

        $validated['phone'] = $this->normalizePhone($validated['phone']);
        $validated['is_subscribed'] = $request->boolean('is_subscribed');

        $marketingContact->update($validated);

        return back()->with('success', 'Marketing contact updated.');
    }

    public function destroy(MarketingContact $marketingContact): RedirectResponse
    {
        $marketingContact->delete();
        return back()->with('success', 'Marketing contact deleted.');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Could not read uploaded file.');
        }

        $header = fgetcsv($handle);
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) === 0 || (count($row) === 1 && trim((string) $row[0]) === '')) {
                continue;
            }
            $name = trim((string) ($row[0] ?? ''));
            $phone = $this->normalizePhone((string) ($row[1] ?? ''));
            $email = trim((string) ($row[2] ?? ''));
            $tags = trim((string) ($row[3] ?? ''));

            if (strlen($phone) < 10) {
                $skipped++;
                continue;
            }

            MarketingContact::updateOrCreate(
                ['phone' => $phone],
                [
                    'name' => $name !== '' ? $name : null,
                    'email' => $email !== '' ? $email : null,
                    'tags' => $tags !== '' ? $tags : null,
                    'source' => 'import',
                    'is_subscribed' => true,
                ]
            );
            $imported++;
        }
        fclose($handle);

        return back()->with('success', "Imported {$imported} marketing contacts ({$skipped} skipped).");
    }

    public function sample(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['name', 'phone', 'email', 'tags']);
            fputcsv($out, ['Rahul Sharma', '919876543210', 'rahul@example.com', 'haircare,lead']);
            fputcsv($out, ['Priya Verma', '9876543211', 'priya@example.com', 'skincare']);
            fclose($out);
        }, 'marketing-contacts-sample.csv', ['Content-Type' => 'text/csv']);
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'name', 'phone', 'email', 'tags', 'source', 'is_subscribed', 'created_at']);
            MarketingContact::orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id,
                        $r->name,
                        $r->phone,
                        $r->email,
                        $r->tags,
                        $r->source,
                        $r->is_subscribed ? '1' : '0',
                        $r->created_at?->toDateTimeString(),
                    ]);
                }
            });
            fclose($out);
        }, 'marketing-contacts-export-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }
        return $digits;
    }
}
