<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PdfExportController extends Controller
{
    public function __construct(private UsageService $usage) {}

    /**
     * POST /api/chat/conversations/{id}/export-pdf
     * Body: { "conclusions_only": true|false }
     * Returns: { "url": "http://192.168.x.x:8000/storage/..." }
     *
     * Requires: composer require barryvdh/laravel-dompdf
     * Requires: php artisan storage:link
     */
    public function export(Request $request, int $id)
    {
        $request->validate([
            'conclusions_only' => ['boolean'],
        ]);

        // Enforce monthly export quota
        if (! $this->usage->canConsume($request->user(), 'exports')) {
            return $this->usage->deniedResponse($request->user(), 'exports');
        }

        $conversation = Conversation::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with('messages')
            ->firstOrFail();

        $conclusionsOnly = $request->boolean('conclusions_only', false);

        $messages = $conclusionsOnly
            ? $conversation->messages->where('role', 'assistant')
            : $conversation->messages;

        // Check DomPDF is installed
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return response()->json([
                'message' => 'PDF library not installed. Run: composer require barryvdh/laravel-dompdf',
            ], 501);
        }

        $html = $this->buildHtml($conversation, $messages, $conclusionsOnly);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4');
        $filename = 'chat_export_'.$id.'_'.time().'.pdf';
        $path = 'exports/'.$filename;

        // Ensure exports dir exists
        Storage::disk('public')->makeDirectory('exports');
        Storage::disk('public')->put($path, $pdf->output());

        // ── Build URL reachable from the mobile device ────────────────────────
        // APP_URL=http://localhost:8000 is not reachable from a physical phone.
        // We use the request's own host (which the phone used to reach Laravel)
        // so the download URL works on any network without changing .env.
        $host = $request->getSchemeAndHttpHost(); // e.g. http://192.168.100.7:8000
        $fileUrl = $host.'/storage/'.$path;

        // Count this export against the user's monthly quota
        $this->usage->record($request->user(), 'export');

        return response()->json(['url' => $fileUrl]);
    }

    private function buildHtml(Conversation $conv, $messages, bool $conclusionsOnly): string
    {
        $title = e($conv->title);
        $dataset = e($conv->dataset_name ?? 'Unknown Dataset');
        $type = $conclusionsOnly ? 'AI Conclusions' : 'Full Conversation';
        $date = now()->format('d/m/Y H:i');
        $rows = '';

        foreach ($messages as $msg) {
            $role = $msg->role === 'assistant' ? 'AI Analyst' : 'User';
            $color = $msg->role === 'assistant' ? '#1D4ED8' : '#374151';
            $bg = $msg->role === 'assistant' ? '#EFF6FF' : '#F9FAFB';
            $time = $msg->created_at->format('H:i');

            // Strip any embedded chart JSON from the prose; show a readable note
            // in its place instead of dumping raw JSON into the PDF.
            $split = $msg->role === 'assistant'
                ? \App\Support\AiChartExtractor::split($msg->content)
                : ['text' => $msg->content, 'chart' => null];
            $content = nl2br(e($split['text']));
            if ($split['chart'] !== null) {
                $chartTitle = trim((string) ($split['chart']['title'] ?? ''));
                $label = $chartTitle !== '' ? 'Chart: '.$chartTitle : 'Chart';
                $content .= '<div style="margin-top:8px;font-size:12px;color:#1D4ED8;">'
                    .'&#9632; ['.e($label).']</div>';
            }

            $rows .= <<<ROW
            <div style="margin-bottom:16px;padding:14px 16px;background:{$bg};
                border-radius:10px;border-left:4px solid {$color};">
                <div style="font-size:11px;color:#6B7280;margin-bottom:6px;">
                    <strong style="color:{$color}">{$role}</strong> &nbsp;·&nbsp; {$time}
                </div>
                <div style="font-size:13px;color:#111827;line-height:1.6;">{$content}</div>
            </div>
ROW;
        }

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; color: #111827; margin: 0; padding: 32px; }
  .header { border-bottom: 2px solid #3B82F6; padding-bottom: 16px; margin-bottom: 24px; }
  .badge { display:inline-block; background:#DBEAFE; color:#1D4ED8;
           padding:3px 10px; border-radius:20px; font-size:11px; font-weight:bold; }
  h1 { font-size:20px; color:#111827; margin:8px 0 4px; }
  .meta { font-size:12px; color:#6B7280; }
  .footer { margin-top:32px; padding-top:12px; border-top:1px solid #E5E7EB;
            font-size:11px; color:#9CA3AF; text-align:center; }
</style>
</head>
<body>
  <div class="header">
    <span class="badge">AdminView — {$type}</span>
    <h1>{$title}</h1>
    <div class="meta">
      Dataset: <strong>{$dataset}</strong> &nbsp;·&nbsp; Exported: {$date}
    </div>
  </div>
  {$rows}
  <div class="footer">Generated by AdminView AI Analyst &nbsp;·&nbsp; {$date}</div>
</body>
</html>
HTML;
    }
}
