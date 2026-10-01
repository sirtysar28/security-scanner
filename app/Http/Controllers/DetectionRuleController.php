<?php

namespace App\Http\Controllers;

use App\Models\DetectionRule;
use App\Models\Threat;
use Illuminate\Http\Request;

class DetectionRuleController extends Controller
{
    public function index()
    {
        $rules = DetectionRule::orderBy('category')->orderBy('name')->paginate(20);

        return view('rules.index', compact('rules'));
    }

    public function create()
    {
        return view('rules.form', ['rule' => new DetectionRule]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DetectionRule::create($data);

        return redirect()->route('rules.index')->with('success', 'Rule deteksi berhasil dibuat.');
    }

    public function edit(DetectionRule $rule)
    {
        return view('rules.form', compact('rule'));
    }

    public function update(Request $request, DetectionRule $rule)
    {
        $rule->update($this->validated($request));

        return redirect()->route('rules.index')->with('success', 'Rule deteksi berhasil diperbarui.');
    }

    public function toggle(DetectionRule $rule)
    {
        $rule->update(['enabled' => ! $rule->enabled]);

        return back()->with('success', 'Rule '.($rule->enabled ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(DetectionRule $rule)
    {
        $rule->delete();

        return back()->with('success', 'Rule dihapus.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:'.implode(',', array_keys(DetectionRule::CATEGORIES))],
            'patterns' => ['required', 'string'],
            'severity' => ['required', 'in:'.implode(',', Threat::SEVERITIES)],
            'file_types' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'patterns.required' => 'Minimal satu pattern wajib diisi (satu pattern per baris).',
        ]);

        // Validasi setiap pattern adalah regex valid
        foreach (preg_split('/\r?\n/', $data['patterns']) as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            if (@preg_match($p, '') === false) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'patterns' => 'Pattern bukan regex valid: '.$p,
                ]);
            }
        }

        $data['file_types'] = $data['file_types'] ?? '.php,.phtml,.inc,.js,.html';

        return $data;
    }
}
