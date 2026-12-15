{{-- Plain-text email: {!! !!} is used on purpose so apostrophes and ampersands are not turned into HTML codes. --}}
{!! $replyBody !!}

--
Teyvat Travel Services
The Director's desk
{!! config('agency.desk_email') !!}

------------------------------------------------------------
On {!! $inquiry->created_at->timezone(config('agency.timezone'))->format('F j, Y') !!}, {!! $inquiry->name !!} wrote:

{!! $quoted !!}
