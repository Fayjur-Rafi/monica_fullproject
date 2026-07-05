<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Models\Contact;
use App\Models\Vault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactController extends ApiController
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');

        parent::__construct();
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $contacts = Contact::query()
            ->whereHas('vault', function ($query) use ($user) {
                $query->where('account_id', $user->account_id);
            })
            ->where('listed', true);

        if ($request->filled('favorite')) {
            $contacts->where('is_favorite', (bool) $request->boolean('favorite'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $contacts->where(function ($query) use ($search) {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('middle_name', 'like', "%{$search}%")
                    ->orWhere('nickname', 'like', "%{$search}%")
                    ->orWhere('maiden_name', 'like', "%{$search}%")
                    ->orWhere('personal_note', 'like', "%{$search}%");
            });
        }

        $contacts->orderBy('last_updated_at', 'desc');

        $contacts = $contacts->paginate($this->getLimitPerPage());

        return response()->json([
            'data' => $contacts->getCollection()->map(fn (Contact $contact) => $this->transform($contact)),
            'meta' => [
                'current_page' => $contacts->currentPage(),
                'last_page' => $contacts->lastPage(),
                'per_page' => $contacts->perPage(),
                'total' => $contacts->total(),
            ],
        ]);
    }

    public function favorites(Request $request)
    {
        $user = $request->user();

        $contacts = Contact::query()
            ->whereHas('vault', function ($query) use ($user) {
                $query->where('account_id', $user->account_id);
            })
            ->where('listed', true)
            ->where('is_favorite', true)
            ->orderBy('last_updated_at', 'desc')
            ->paginate($this->getLimitPerPage());

        return response()->json([
            'data' => $contacts->getCollection()->map(fn (Contact $contact) => $this->transform($contact)),
            'meta' => [
                'current_page' => $contacts->currentPage(),
                'last_page' => $contacts->lastPage(),
                'per_page' => $contacts->perPage(),
                'total' => $contacts->total(),
            ],
        ]);
    }

    public function storeFavorite(Request $request, Contact $contact)
    {
        $this->authorizeContact($request->user(), $contact);

        $contact->forceFill(['is_favorite' => true])->save();

        return response()->json($this->transform($contact->fresh()));
    }

    public function destroyFavorite(Request $request, Contact $contact)
    {
        $this->authorizeContact($request->user(), $contact);

        $contact->forceFill(['is_favorite' => false])->save();

        return response()->json($this->transform($contact->fresh()));
    }

    public function updateNote(Request $request, Contact $contact)
    {
        $this->authorizeContact($request->user(), $contact);

        $data = $request->validate([
            'personal_note' => ['nullable', 'string'],
        ]);

        $contact->forceFill(['personal_note' => $data['personal_note']])->save();

        return response()->json($this->transform($contact->fresh()));
    }

    public function toggleFavorite(Request $request, Contact $contact)
    {
        $this->authorizeContact($request->user(), $contact);

        $contact->forceFill(['is_favorite' => ! $contact->is_favorite])->save();

        return response()->json($this->transform($contact->fresh()));
    }

    public function show(Request $request, Contact $contact)
    {
        $this->authorizeContact($request->user(), $contact);

        return response()->json($this->transform($contact->fresh()));
    }

    public function stats(Request $request)
    {
        $user = $request->user();

        $stats = Contact::query()
            ->whereHas('vault', function ($query) use ($user) {
                $query->where('account_id', $user->account_id);
            })
            ->selectRaw('COUNT(*) as total_contacts')
            ->selectRaw('SUM(CASE WHEN is_favorite = 1 THEN 1 ELSE 0 END) as favorite_contacts')
            ->selectRaw('SUM(CASE WHEN COALESCE(personal_note, "") <> "" THEN 1 ELSE 0 END) as contacts_with_notes')
            ->first();

        return response()->json([
            'data' => [
                'total_contacts' => (int) ($stats->total_contacts ?? 0),
                'favorite_contacts' => (int) ($stats->favorite_contacts ?? 0),
                'contacts_with_notes' => (int) ($stats->contacts_with_notes ?? 0),
            ],
        ]);
    }

    private function authorizeContact($user, Contact $contact): void
    {
        $contact->loadMissing('vault');

        if ($contact->vault->account_id !== $user->account_id) {
            abort(404);
        }
    }

    private function transform(Contact $contact): array
    {
        return [
            'id' => $contact->id,
            'first_name' => $contact->first_name,
            'last_name' => $contact->last_name,
            'middle_name' => $contact->middle_name,
            'nickname' => $contact->nickname,
            'maiden_name' => $contact->maiden_name,
            'is_favorite' => (bool) $contact->is_favorite,
            'personal_note' => $contact->personal_note,
            'created_at' => $contact->created_at?->toISOString(),
            'updated_at' => $contact->updated_at?->toISOString(),
        ];
    }
}
