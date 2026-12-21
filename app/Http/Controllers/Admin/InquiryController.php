<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInquiryReplyRequest;
use App\Http\Requests\Admin\UpdateInquiryStatusRequest;
use App\Mail\InquiryReplyMail;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class InquiryController extends Controller
{
    /** FR-43: email a reply to the customer, keep it in the inquiry's history and mark the inquiry resolved. */
    public function reply(StoreInquiryReplyRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validated();

        // One reply per message at a time, so a double click (or two admins) cannot email the customer twice.
        $lock = Cache::lock('inquiry-reply:'.$inquiry->id, 30);

        if (! $lock->get()) {
            return $this->failure('A reply to this message is already being sent. Wait a moment and check the history before sending again.');
        }

        try {
            // Send first: if the mail server refuses, nothing is saved and the inquiry keeps its status.
            try {
                Mail::to($inquiry->email)->send(new InquiryReplyMail($inquiry, $data['subject'], $data['body']));
            } catch (Throwable $e) {
                report($e);

                return $this->failure('The email could not be sent, so nothing was saved. Check the mail settings and try again.');
            }

            try {
                DB::transaction(function () use ($inquiry, $data, $request) {
                    $inquiry->replies()->create([
                        'user_id' => $request->user()->id,
                        'subject' => $data['subject'],
                        'body' => $data['body'],
                        'sent_at' => now(),
                    ]);

                    $inquiry->update([
                        'status' => Inquiry::STATUS_RESOLVED,
                        // replied_at keeps the time of the first answer, so it measures how fast the desk responds.
                        'replied_at' => $inquiry->replied_at ?? now(),
                        'handled_by' => $request->user()->id,
                    ]);
                });
            } catch (Throwable $e) {
                report($e);

                // The customer already has the email. Say so, and do not refill the form: sending again would duplicate it.
                return $this->failure('The email WAS sent to '.$inquiry->email.', but it could not be saved to the history. Do not send it again; ask the developer to check the error log.', keepInput: false);
            }
        } finally {
            $lock->release();
        }

        return back(fallback: route('admin.dashboard'))
            ->with('inquiry_status', 'Reply sent to '.$inquiry->email.'.');
    }

    /** Change the status by hand, for example to "in progress" while the desk is still working on it. */
    public function updateStatus(UpdateInquiryStatusRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $status = $request->validated('status');

        $inquiry->update([
            'status' => $status,
            'handled_by' => $inquiry->handled_by ?? $request->user()->id,
        ]);

        return back(fallback: route('admin.dashboard'))
            ->with('inquiry_status', 'Marked '.$inquiry->name.'\'s message as '.$status.'.');
    }

    private function failure(string $message, bool $keepInput = true): RedirectResponse
    {
        $redirect = back(fallback: route('admin.dashboard'));

        return ($keepInput ? $redirect->withInput() : $redirect)->with('inquiry_error', $message);
    }
}
