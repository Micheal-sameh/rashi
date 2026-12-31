{{-- Google opens in a new tab so an installed app keeps its page. --}}
<a class="button" href="{{ $wallet['url'] }}" data-wallet="{{ $platform }}" data-added="{{ $wallet['added'] ? '1' : '0' }}" @if ($wallet['added']) hidden @endif
    @if ($platform === 'google') target="_blank" rel="noopener" @endif>
    أضف إلى {{ $platform === 'apple' ? 'Apple Wallet' : 'Google Wallet' }}
</a>
