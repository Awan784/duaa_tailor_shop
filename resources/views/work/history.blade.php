@extends('work.layout')
@section('title', 'My History')

@section('content')
    @php
        $stage = $user->workerStage();
        $stageTag = match ($stage) {
            'cutter' => 'tag-stage-cutter',
            'stitcher' => 'tag-stage-stitcher',
            'checker' => 'tag-stage-checker',
            default => 'tag-pending',
        };
    @endphp

    <a href="{{ route('work.index') }}" class="btn btn-outline btn-sm" style="margin-bottom:12px;">← Back to jobs</a>

    <div class="hero-card">
        <div class="tag-row">
            <span class="tag tag-role">{{ $user->roleLabel() }}</span>
            <span class="tag {{ $stageTag }}">My History</span>
            <span class="tag tag-done">{{ $totalJobs }} Done</span>
        </div>
        <h2>Job History</h2>
        <p class="muted">Tap a job to open details.</p>
        <div class="meta-row" style="margin-top:12px;">
            <div class="meta-box">
                <span>Total Jobs</span>
                <strong>{{ $totalJobs }}</strong>
            </div>
            <div class="meta-box">
                <span>Total Price</span>
                <strong>{{ number_format($totalPrice, 2) }}</strong>
            </div>
        </div>
    </div>

    @forelse($logs as $log)
        @php
            $logTag = match ($log->stage) {
                'cutter' => 'tag-stage-cutter',
                'stitcher' => 'tag-stage-stitcher',
                'checker' => 'tag-stage-checker',
                default => 'tag-pending',
            };
            $completedDate = optional($log->completed_at)->format('d M Y')
                ?? optional($log->updated_at)->format('d M Y');
            $photoCount = count($log->images_list);
        @endphp
        <div class="hist-item">
            <button type="button" class="hist-summary" aria-expanded="false">
                <div class="hist-main">
                    <div class="hist-top">
                        <span class="tag {{ $logTag }}">{{ ucfirst($log->stage) }}</span>
                        <span class="tag tag-bill">{{ $log->sale->bill_no ?? ('#'.$log->sale_id) }}</span>
                    </div>
                    <div class="hist-name">{{ $log->sale->customer->name ?? 'Customer' }}</div>
                    <div class="hist-sub muted">
                        {{ $completedDate }}
                        @if($photoCount)
                            · {{ $photoCount }} photo{{ $photoCount > 1 ? 's' : '' }}
                        @endif
                    </div>
                </div>
                <div class="hist-right">
                    <div class="hist-price">{{ number_format((float) $log->price, 2) }}</div>
                    <span class="hist-chevron">›</span>
                </div>
            </button>

            <div class="hist-detail" hidden>
                <div class="meta-row">
                    <div class="meta-box">
                        <span>Completed</span>
                        <strong>{{ $completedDate }}</strong>
                    </div>
                    <div class="meta-box">
                        <span>Bill Date</span>
                        <strong>{{ $log->sale->date ?? '-' }}</strong>
                    </div>
                </div>
                <div class="meta-row" style="margin-top:8px;">
                    <div class="meta-box">
                        <span>Stage</span>
                        <strong>{{ ucfirst($log->stage) }}</strong>
                    </div>
                    <div class="meta-box">
                        <span>Price</span>
                        <strong>{{ number_format((float) $log->price, 2) }}</strong>
                    </div>
                </div>

                @if($log->notes)
                    <div class="hist-notes">
                        <span class="muted" style="display:block;margin-bottom:4px;font-size:12px;text-transform:uppercase;font-weight:700;">Notes</span>
                        {{ $log->notes }}
                    </div>
                @endif

                @if($photoCount)
                    <div class="img-grid" style="margin-top:12px;">
                        @foreach($log->images_list as $img)
                            <a href="{{ asset($img) }}" target="_blank">
                                <img src="{{ asset($img) }}" alt="work">
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="muted" style="margin-top:10px;">No photos uploaded.</div>
                @endif
            </div>
        </div>
    @empty
        <div class="card empty-state">
            <div class="big">📋</div>
            <h2>No history yet</h2>
            <div class="muted">After you complete jobs, they will appear here.</div>
        </div>
    @endforelse

    <style>
        .hist-item {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            margin-bottom: 10px;
            box-shadow: 0 6px 18px rgba(44,42,38,.05);
            overflow: hidden;
            border-left: 6px solid var(--accent);
        }
        .hist-summary {
            width: 100%;
            border: 0;
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 14px 14px 12px;
            text-align: left;
            cursor: pointer;
            font-family: inherit;
            color: inherit;
        }
        .hist-main { flex: 1; min-width: 0; }
        .hist-top {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 6px;
        }
        .hist-name {
            font-size: 18px;
            font-weight: 750;
            line-height: 1.2;
            margin-bottom: 2px;
        }
        .hist-sub { font-size: 13px; }
        .hist-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .hist-price {
            font-size: 16px;
            font-weight: 800;
            color: var(--accent-ink);
            background: var(--accent-soft);
            padding: 6px 10px;
            border-radius: 999px;
        }
        .hist-chevron {
            font-size: 26px;
            font-weight: 700;
            color: var(--muted);
            transform: rotate(90deg);
            transition: transform .2s ease;
            line-height: 1;
        }
        .hist-item.open .hist-chevron {
            transform: rotate(-90deg);
            color: var(--accent);
        }
        .hist-item.open .hist-summary {
            background: linear-gradient(180deg, var(--accent-soft), #fff);
            border-bottom: 1px solid var(--line);
        }
        .hist-detail {
            padding: 12px 14px 16px;
            background: #fff;
        }
        .hist-notes {
            margin-top: 12px;
            background: #faf8f4;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 12px;
            font-size: 15px;
            font-weight: 600;
            line-height: 1.4;
        }
    </style>

    <script>
        document.querySelectorAll('.hist-summary').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var item = btn.closest('.hist-item');
                var detail = item.querySelector('.hist-detail');
                var isOpen = item.classList.contains('open');

                document.querySelectorAll('.hist-item.open').forEach(function (openItem) {
                    if (openItem !== item) {
                        openItem.classList.remove('open');
                        openItem.querySelector('.hist-detail').hidden = true;
                        openItem.querySelector('.hist-summary').setAttribute('aria-expanded', 'false');
                    }
                });

                if (isOpen) {
                    item.classList.remove('open');
                    detail.hidden = true;
                    btn.setAttribute('aria-expanded', 'false');
                } else {
                    item.classList.add('open');
                    detail.hidden = false;
                    btn.setAttribute('aria-expanded', 'true');
                }
            });
        });
    </script>
@endsection
