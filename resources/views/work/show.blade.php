@extends('work.layout')
@section('title', 'Job Detail')

@section('content')
    @php
        $stage = $user->workerStage();
        $stageTag = match ($order->current_stage) {
            'cutter' => 'tag-stage-cutter',
            'stitcher' => 'tag-stage-stitcher',
            'checker' => 'tag-stage-checker',
            'work_completed' => 'tag-stage-done',
            default => 'tag-pending',
        };
        $customer = $sale->customer;
        $sizeFields = [
            'neck' => 'Neck',
            'shoulders' => 'Shoulders',
            'sleeve_length' => 'Sleeve Length',
            'length' => 'Length',
            'sleeve_opening' => 'Sleeve Opening',
            'chest' => 'Chest',
            'waist' => 'Waist',
            'hips' => 'Hips',
            'Asaan' => 'Asaan',
            'Thighs' => 'Thighs',
            'bottom_length' => 'Bottom Length',
            'mori' => 'Mori',
        ];
        $hasSizes = $customer && collect($sizeFields)->contains(fn ($l, $k) => !empty($customer->{$k}));
    @endphp

    <a href="{{ route('work.index') }}" class="btn btn-outline btn-sm" style="margin-bottom:12px;">← Back</a>

    <div class="hero-card">
        <div class="tag-row">
            <span class="tag {{ $stageTag }}">{{ $order->stageLabel() }}</span>
            <span class="tag tag-bill">{{ $sale->bill_no }}</span>
            <span class="tag tag-customer">{{ $sale->status }}</span>
        </div>
        <h2>{{ $sale->customer->name ?? 'Customer' }}</h2>
        <p class="muted">Complete your step, upload photos, then continue.</p>
        <div class="steps">
            <div class="step {{ $order->current_stage === 'cutter' ? 'active' : (in_array($order->current_stage, ['stitcher','checker','work_completed']) ? 'done' : '') }}">Cut</div>
            <div class="step {{ $order->current_stage === 'stitcher' ? 'active' : (in_array($order->current_stage, ['checker','work_completed']) ? 'done' : '') }}">Stitch</div>
            <div class="step {{ $order->current_stage === 'checker' ? 'active' : ($order->current_stage === 'work_completed' ? 'done' : '') }}">Check</div>
        </div>
        <div class="meta-row" style="margin-top:12px;">
            <div class="meta-box">
                <span>Date</span>
                <strong>{{ $sale->date ?? '-' }}</strong>
            </div>
            <div class="meta-box">
                <span>Your Role</span>
                <strong>{{ $user->roleLabel() }}</strong>
            </div>
        </div>
    </div>

    @if($customer && $hasSizes)
        <div class="section-title">Customer Sizes</div>
        <div class="card">
            <div class="size-grid">
                @foreach($sizeFields as $key => $label)
                    @if(!empty($customer->{$key}))
                        <div class="size-item">
                            <span>{{ $label }}</span>
                            <strong>{{ $customer->{$key} }}</strong>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    <div class="section-title">Products</div>
    <div class="card">
        @forelse($products as $p)
            <div class="product-row">
                <div>
                    <strong>{{ $p['name'] }}</strong><br>
                    <span class="muted">SKU: {{ $p['sku'] }}</span>
                </div>
                <span class="qty-chip">Qty {{ $p['quantity'] }}</span>
            </div>
        @empty
            <div class="muted">No products.</div>
        @endforelse
    </div>

    <div class="section-title">Stock Pictures</div>
    <div class="card">
        @php $hasStockImg = false; @endphp
        @foreach($stockImages as $item)
            @if(!empty($item['images']))
                @php $hasStockImg = true; @endphp
                <div style="margin-bottom:12px;">
                    <div class="tag-row">
                        <span class="tag tag-customer">{{ $item['name'] }}</span>
                        @if(!empty($item['sku']))
                            <span class="tag tag-date">{{ $item['sku'] }}</span>
                        @endif
                    </div>
                    <div class="img-grid">
                        @foreach($item['images'] as $img)
                            <a href="{{ asset($img) }}" target="_blank">
                                <img src="{{ asset($img) }}" alt="stock">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
        @unless($hasStockImg)
            <div class="muted">No stock images.</div>
        @endunless
    </div>

    @php
        $historyLogs = $order->logs->whereIn('status', ['completed', 'returned'])->values();
        $latestReturn = $order->logs->where('status', 'returned')->sortByDesc('id')->first();
    @endphp

    @if($latestReturn && $stage === 'cutter')
        <div class="section-title">Returned By Stitcher</div>
        <div class="card" style="border:2px solid #b42318;background:#fff5f5;">
            <div class="tag-row">
                <span class="tag" style="background:#b42318;color:#fff;">Returned</span>
                <span class="tag tag-pending">Fix & forward again</span>
            </div>
            <strong>{{ $latestReturn->user->name ?? 'Stitcher' }}</strong>
            @if($latestReturn->notes)
                <div style="margin-top:8px;font-weight:600;">{{ $latestReturn->notes }}</div>
            @endif
            @if(count($latestReturn->images_list))
                <div class="img-grid">
                    @foreach($latestReturn->images_list as $img)
                        <a href="{{ asset($img) }}" target="_blank">
                            <img src="{{ asset($img) }}" alt="return">
                        </a>
                    @endforeach
                </div>
            @endif
            <div class="muted" style="margin-top:8px;">Your previous price was reset to 0. You can add price again (optional).</div>
        </div>
    @endif

    @if($historyLogs->count())
        <div class="section-title">Previous Work</div>
        @foreach($historyLogs as $log)
            @php
                $logTag = match ($log->stage) {
                    'cutter' => 'tag-stage-cutter',
                    'stitcher' => 'tag-stage-stitcher',
                    'checker' => 'tag-stage-checker',
                    default => 'tag-pending',
                };
                $isReturned = $log->status === 'returned';
            @endphp
            <div class="card work-log" @if($isReturned) style="border-left-color:#b42318;" @endif>
                <div class="tag-row">
                    <span class="tag {{ $logTag }}">{{ ucfirst($log->stage) }}</span>
                    @if($isReturned)
                        <span class="tag" style="background:#b42318;color:#fff;">Returned</span>
                    @else
                        <span class="tag tag-done">Done</span>
                    @endif
                    {{-- Workers must not see each other's prices --}}
                    @if(!$isReturned && (int) ($log->user_id ?? 0) === (int) $user->id)
                        <span class="tag tag-price">{{ number_format((float)$log->price, 2) }}</span>
                    @endif
                </div>
                <strong>{{ $log->user->name ?? '-' }}</strong>
                @if($log->notes)
                    <div class="muted" style="margin-top:6px;">{{ $log->notes }}</div>
                @endif
                @if(count($log->images_list))
                    <div class="img-grid">
                        @foreach($log->images_list as $img)
                            <a href="{{ asset($img) }}" target="_blank">
                                <img src="{{ asset($img) }}" alt="work">
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    @endif

    <div class="section-title">Complete Your Work</div>
    <div class="card" style="border: 2px solid color-mix(in srgb, var(--accent) 40%, var(--line)); background: linear-gradient(180deg, #fff, var(--accent-soft));">
        <div class="tag-row">
            <span class="tag tag-role">Your turn</span>
            @if($stage === 'cutter')
                <span class="tag tag-pending">Photos required · Price optional</span>
            @else
                <span class="tag tag-pending">Photos + Price required</span>
            @endif
        </div>
        <form action="{{ route('work.complete', $order->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <label for="price">
                Your Price @if($stage === 'cutter')(optional)@else*@endif
            </label>
            <input type="number" step="0.01" min="0" name="price" id="price"
                   value="{{ old('price') }}"
                   @if($stage !== 'cutter') required @endif
                   placeholder="{{ $stage === 'cutter' ? 'Optional price' : 'Enter price' }}">

            <label for="images">Upload Photos *</label>
            <input type="file" name="images[]" id="images" accept="image/*" capture="environment" multiple required>

            <label for="notes">Notes (optional)</label>
            <textarea name="notes" id="notes" rows="3" placeholder="Any note">{{ old('notes') }}</textarea>

            @if($nextUsers->count())
                <label for="next_user_id">
                    @if($stage === 'cutter')
                        Assign Stitcher *
                    @else
                        Assign Checker *
                    @endif
                </label>
                <select name="next_user_id" id="next_user_id" required>
                    <option value="">Select person</option>
                    @foreach($nextUsers as $nu)
                        <option value="{{ $nu->id }}" {{ (string) old('next_user_id') === (string) $nu->id ? 'selected' : '' }}>
                            {{ $nu->name }} @if($nu->phone) ({{ $nu->phone }}) @endif
                        </option>
                    @endforeach
                </select>
            @endif

            <button type="submit" class="btn btn-primary" style="margin-top:16px;">
                @if($stage === 'checker')
                    ✓ Mark Complete
                @else
                    Submit & Assign Next →
                @endif
            </button>
        </form>
    </div>

    @if($stage === 'stitcher')
        <div class="section-title">Return To Cutter</div>
        <div class="card" style="border:2px solid #b42318;background:#fff8f7;">
            <div class="tag-row">
                <span class="tag" style="background:#b42318;color:#fff;">Return</span>
                <span class="tag tag-pending">Photo + comment required</span>
            </div>
            <p class="muted" style="margin:0 0 10px;">If cutting has a problem, return this job to cutter. Cutter price will become 0.</p>
            <form action="{{ route('work.returnToCutter', $order->id) }}" method="POST" enctype="multipart/form-data"
                  onsubmit="return confirm('Return this job to cutter? Cutter price will be reset to 0.');">
                @csrf
                <label for="return_images">Return Photos *</label>
                <input type="file" name="images[]" id="return_images" accept="image/*" capture="environment" multiple required>

                <label for="return_notes">Return Comment *</label>
                <textarea name="notes" id="return_notes" rows="3" required placeholder="Why are you returning this job?">{{ old('notes') }}</textarea>

                <button type="submit" class="btn" style="margin-top:16px;background:#b42318;color:#fff;">
                    ← Return To Cutter
                </button>
            </form>
        </div>
    @endif
@endsection
