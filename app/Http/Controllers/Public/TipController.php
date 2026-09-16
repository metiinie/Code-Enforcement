<?php
// app/Http/Controllers/Public/TipController.php
namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Tip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Models\SubCity;
use App\Models\Woreda;

class TipController extends Controller
{
    /**
     * Show the tip submission form
     */
    public function create()
    {
        $subCities = SubCity::all();
        $woredas = Woreda::all();
        return view('portal.tip.create', compact('subCities', 'woredas'));
    }

    /**
     * Store a new tip
     */
    public function store(Request $request, \App\Domain\Tips\Actions\SubmitPublicTipAction $action)
    {
        $data = \App\Domain\Tips\DTOs\PublicTipData::fromRequest($request);

        $result = $action->execute($data);

        return view('portal.tip.submit-success', [
            'tip' => $result['tip'],
            'trackingUrl' => $result['tracking_url'],
        ]);
    }

    /**
     * Track anonymous tip using token
     */
    public function trackAnonymous($token, \App\Domain\Tips\Actions\TrackAnonymousTipAction $tracker)
    {
        $tip = $tracker->execute($token);

        if (!$tip) {
            return redirect()->route('home')
                ->with('error', 'ልክ ያልሆነ የመከታተያ አገናኝ');
        }

        return view('portal.tip.status', compact('tip'));
    }
}
