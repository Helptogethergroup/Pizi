<?php

namespace App\Services;

use App\Models\RentBill;
use App\Models\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The tenant's details as a PDF: one copy for the owner's records and one the owner can send to the tenant.
 * It carries everything the Add Tenant form holds: the photo, personal and address details, the stay, the security
 * deposit and advance rent (paid and pending), lock-in, verification, documents and the two signatures.
 * The tenant copy leaves out the owner's private notes and carries the tenant app's Play Store link.
 * The caller has already checked that the signed-in person may see this tenant.
 */
class TenantDetailsPdf
{
    /** @return array{0: string, 1: string} file name and the PDF bytes */
    public function make(Tenant $tenant, bool $forOwner): array
    {
        $tenant->loadMissing('documents', 'property.city', 'property.locality');

        $latest = fn (string $type) => $tenant->documents->where('document_type', $type)->sortByDesc('id')->first();

        $advance = RentBill::where('tenant_id', $tenant->id)->where('notes', 'like', 'Advance rent%')->orderBy('id')->first();
        $advanceMonths = null;
        if ($advance && preg_match('/\((\d+) month/', (string) $advance->notes, $m)) {
            $advanceMonths = (int) $m[1];
        }

        // everything received from this tenant so far: security deposit, advance rent, and rent & other bills
        $bills = RentBill::where('tenant_id', $tenant->id)->when($advance, fn ($q) => $q->where('id', '!=', $advance->id))
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(paid_amount), 0) as paid, COALESCE(SUM(due_amount), 0) as due')->first();
        $depositPaid = (float) ($tenant->security_deposit_paid ?? 0);
        $received = [
            'deposit' => $depositPaid,
            'advance' => $advance ? (float) $advance->paid_amount : 0.0,
            'bills' => (float) $bills->paid,
            'bill_count' => (int) $bills->n,
        ];
        $received['total'] = $received['deposit'] + $received['advance'] + $received['bills'];
        $received['pending'] = max(0, (float) $tenant->security_deposit - $depositPaid)
            + ($advance ? max(0, (float) $advance->due_amount) : 0) + max(0, (float) $bills->due);

        $bytes = Pdf::loadView('pdf.tenant-details', [
            'received' => $received,
            'tenant' => $tenant,
            'forOwner' => $forOwner,
            'photo' => $this->image($latest('photo'), 420, 'jpeg'),
            'tenantSignature' => $this->image($latest('tenant_signature'), 600, 'png'),
            'ownerSignature' => $this->image($latest('owner_signature'), 600, 'png'),
            'advance' => $advance,
            'advanceMonths' => $advanceMonths,
        ])->setPaper('a4')->output();

        $name = 'Tenant-' . Str::slug($tenant->name ?: 'details') . ($forOwner ? '-owner-copy' : '-tenant-copy') . '.pdf';

        return [$name, $bytes];
    }

    /** A stored picture as a data: address that fits in the PDF (shrunk when GD is there), or null when it cannot be read. */
    private function image($document, int $maxSide, string $as): ?string
    {
        if (!$document || !$document->file_path || str_starts_with($document->file_path, 'http')) {
            return null;
        }
        try {
            $raw = Storage::disk('public')->get($document->file_path);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$raw) {
            return null;
        }

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($raw);
            if ($src) {
                $w = imagesx($src);
                $h = imagesy($src);
                $scale = min(1, $maxSide / max($w, $h));
                $nw = max(1, (int) round($w * $scale));
                $nh = max(1, (int) round($h * $scale));
                $dst = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                ob_start();
                $as === 'png' ? imagepng($dst) : imagejpeg($dst, null, 85);
                $out = ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);

                return 'data:image/' . $as . ';base64,' . base64_encode($out);
            }
        }

        // no GD: only a small picture is sent as it is
        if (strlen($raw) > 1500000) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($raw) ?: 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }
}
