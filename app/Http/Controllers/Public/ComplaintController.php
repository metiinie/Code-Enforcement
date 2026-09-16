<?php
// app/Http/Controllers/Public/ComplaintController.php
namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\CaseUpdate as ComplaintUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Models\SubCity;
use App\Models\Woreda;

class ComplaintController extends Controller
{
    /**
     * Show the complaint submission form
     */
    public function create()
    {
        $subCities = SubCity::all();
        $woredas = Woreda::all();
        return view('portal.complaint.create', compact('subCities', 'woredas'));
    }

    /**
     * Store a new complaint
     */
    public function store(Request $request, \App\Domain\Complaints\Actions\CreateComplaintAction $action)
    {
        $data = \App\Domain\Complaints\DTOs\ComplaintData::fromRequest($request);

        $complaint = $action->execute($data);

        return redirect()->route('complaint.status', ['ticket' => $complaint->ticket_number])
            ->with('success', 'ቅሬታዎ በተሳካ ሁኔታ ቀርቧል። የቲኬት ቁጥርዎ: ' . $complaint->ticket_number);
    }

    /**
     * Show the complaint tracking form
     */
    public function track(Request $request)
    {
        $ticket = $request->get('ticket');

        if ($ticket) {
            return redirect()->route('complaint.status', ['ticket' => $ticket]);
        }

        return view('portal.complaint.track');
    }

    /**
     * Show complaint status by ticket number
     */
    public function showStatus($ticket, \App\Domain\Complaints\Actions\TrackComplaintAction $tracker)
    {
        $result = $tracker->execute($ticket);

        if (!$result) {
            return redirect()->route('complaint.track')
                ->with('error', 'ቲኬት ቁጥሩ አልተገኘም። እባክዎ ዳግም ይሞክሩ።');
        }

        $complaint = $result['complaint'];
        $updates = $result['updates'];

        return view('portal.complaint.status', compact('complaint', 'updates'));
    }

    /**
     * Check complaint status via AJAX
     */
    public function checkStatus(Request $request)
    {
        $request->validate([
            'ticket_number' => 'required|string',
        ]);

        $complaint = Complaint::where('ticket_number', $request->ticket_number)->first();

        if (!$complaint) {
            return response()->json([
                'found' => false,
                'message' => 'ቲኬት ቁጥሩ አልተገኘም'
            ]);
        }

        // Increment view count for AJAX checks too
        $complaint->increment('view_count');
        $complaint->update(['last_viewed_by_complainant' => now()]);

        return response()->json([
            'found' => true,
            'ticket_number' => $complaint->ticket_number,
            'full_name' => $complaint->full_name,
            'status' => $complaint->status_name,
            'status_code' => $complaint->status,
            'priority' => $complaint->priority_name,
            'created_at' => $complaint->created_at->format('Y-m-d H:i'),
            'last_update' => $complaint->updated_at->diffForHumans(),
            'resolution' => $complaint->resolution,
            'resolved_at' => $complaint->resolved_at ? $complaint->resolved_at->format('Y-m-d H:i') : null,
            'status_color' => match ($complaint->status) {
                'pending' => 'warning',
                'under_review' => 'info',
                'assigned' => 'primary',
                'investigating' => 'info',
                'resolved' => 'success',
                'closed' => 'secondary',
                'reopened' => 'danger',
                default => 'secondary'
            },
        ]);
    }
}
