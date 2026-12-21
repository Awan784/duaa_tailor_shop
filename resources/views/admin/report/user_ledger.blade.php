@extends('admin.layout.interface')
@section('content')
    <div class="main_content_iner overly_inner">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-12">
                    <div class="page_title_box d-flex align-items-center justify-content-between">
                        <div class="page_title_left">
                            <h3 class="f_s_30 f_w_700 text_white">User Ledger Report</h3>
                            <ol class="breadcrumb page_bradcam mb-0">
                                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item">Reports</li>
                                <li class="breadcrumb-item active">User Ledger</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="white_card mb-3">
                <div class="card-body">
                    <h4 class="mb-3">Select User and Date Range</h4>
                    <form method="GET" action="{{ route('report.user-ledger') }}">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label" for="user_id">Worker</label>
                                <select name="user_id" id="user_id" class="form-control" required>
                                    <option value="">Select worker</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" {{ (string) request('user_id') === (string) $user->id ? 'selected' : '' }}>
                                            {{ $user->name }} — {{ $user->roleLabel() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="from_date">From Date</label>
                                <input type="date" name="from_date" id="from_date" class="form-control"
                                       value="{{ $fromDate }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="to_date">To Date</label>
                                <input type="date" name="to_date" id="to_date" class="form-control"
                                       value="{{ $toDate }}" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Show Report</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @if ($hasReport)
                <div class="white_card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h4 class="mb-1">{{ $selectedUser->name }} — {{ $selectedUser->roleLabel() }}</h4>
                                <div class="text-muted">{{ $rangeLabel }}</div>
                            </div>
                            <a href="{{ route('report.user-ledger.print', request()->query()) }}"
                               target="_blank" class="btn btn-primary">
                                <i class="fa fa-print me-1"></i> Print / Save PDF
                            </a>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Total Earned</div>
                                    <div class="fw-bold">{{ number_format($totalPrice, 2) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Total Paid</div>
                                    <div class="fw-bold text-success">{{ number_format($totalPaid, 2) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-muted small">Balance Due</div>
                                    <div class="fw-bold text-danger">{{ number_format($totalDue, 2) }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Sr#</th>
                                        <th>DC No.</th>
                                        <th>Job</th>
                                        <th>Sale Date</th>
                                        <th>Work Date</th>
                                        <th class="text-end">Price</th>
                                        <th>Status</th>
                                        <th>Images</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($entries as $key => $entry)
                                        <tr>
                                            <td>{{ $key + 1 }}</td>
                                            <td>{{ $entry->sale?->bill_no ?? '-' }}</td>
                                            <td>{{ ucfirst($entry->stage) }}</td>
                                            <td>{{ $entry->sale?->date ? \Carbon\Carbon::parse($entry->sale->date)->format('d M Y') : '-' }}</td>
                                            <td>{{ $entry->completed_at?->format('d M Y') ?? '-' }}</td>
                                            <td class="text-end">{{ number_format((float) $entry->price, 2) }}</td>
                                            <td>
                                                @if ($entry->isPaid())
                                                    <span class="badge bg-success">Paid {{ $entry->paid_at?->format('d M Y') }}</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">Unpaid</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $imageCount = collect($entry->imageGroups ?? [])->sum(fn ($group) => count($group['items']));
                                                    $previewImages = collect($entry->imageGroups ?? [])->flatMap(fn ($group) => $group['items'])->take(3);
                                                @endphp
                                                @if ($imageCount)
                                                    <button type="button"
                                                            class="ledger-photos-btn"
                                                            data-bill="{{ $entry->sale?->bill_no ?? ('#'.$entry->sale_id) }}"
                                                            data-stage="{{ ucfirst($entry->stage) }}"
                                                            data-groups='@json($entry->imageGroups)'>
                                                        <span class="ledger-photos-previews">
                                                            @foreach ($previewImages as $image)
                                                                <img src="{{ $image['src'] }}" alt="">
                                                            @endforeach
                                                        </span>
                                                        <span class="ledger-photos-label">
                                                            <i class="fa fa-images"></i>
                                                            View {{ $imageCount }} photo{{ $imageCount > 1 ? 's' : '' }}
                                                        </span>
                                                    </button>
                                                @else
                                                    <span class="text-muted">No photos</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($entry->isPaid())
                                                    <span class="text-muted">—</span>
                                                @elseif ((float) $entry->price <= 0)
                                                    <span class="text-muted">No amount</span>
                                                @else
                                                    <form method="POST" action="{{ route('report.user-ledger.pay', $entry->id) }}"
                                                          onsubmit="return confirm('Pay {{ number_format((float) $entry->price, 2) }} for {{ $entry->sale?->bill_no ?? ('#'.$entry->sale_id) }}?');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success">Pay</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="9" class="text-center text-muted py-4">No completed work found for this user in the selected date range.</td></tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="5" class="text-end">Total</th>
                                        <th class="text-end">{{ number_format($totalPrice, 2) }}</th>
                                        <th colspan="3"></th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="text-end">Paid</th>
                                        <th class="text-end text-success">{{ number_format($totalPaid, 2) }}</th>
                                        <th colspan="3"></th>
                                    </tr>
                                    <tr>
                                        <th colspan="5" class="text-end">Due</th>
                                        <th class="text-end text-danger">{{ number_format($totalDue, 2) }}</th>
                                        <th colspan="3"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

            <div class="modal fade" id="ledgerImagesModal" tabindex="-1" aria-labelledby="ledgerImagesModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content ledger-photo-modal">
                        <div class="modal-header ledger-photo-header">
                            <div>
                                <div class="ledger-photo-kicker">Job photos</div>
                                <h5 class="modal-title" id="ledgerImagesModalTitle">Photos</h5>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="ledger-photo-tabs" id="ledgerPhotoTabs"></div>
                            <div id="ledgerPhotoBody"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ledger-lightbox" id="ledgerLightbox" hidden>
                <button type="button" class="ledger-lightbox-close" aria-label="Close preview">&times;</button>
                <button type="button" class="ledger-lightbox-nav prev" aria-label="Previous photo">&#8249;</button>
                <img src="" alt="Preview" id="ledgerLightboxImage">
                <button type="button" class="ledger-lightbox-nav next" aria-label="Next photo">&#8250;</button>
                <div class="ledger-lightbox-caption" id="ledgerLightboxCaption"></div>
            </div>

    <style>
        .ledger-photos-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 6px 10px 6px 6px;
            border: 1px solid #e6e3dc;
            border-radius: 12px;
            background: #fff;
            color: #2c2a26;
            box-shadow: 0 6px 16px rgba(44, 42, 38, 0.06);
        }
        .ledger-photos-btn:hover {
            border-color: #c2a15a;
            background: #fbf8f1;
        }
        .ledger-photos-previews { display: flex; }
        .ledger-photos-previews img {
            width: 34px;
            height: 34px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #fff;
            margin-left: -8px;
            box-shadow: 0 1px 4px rgba(0,0,0,.12);
        }
        .ledger-photos-previews img:first-child { margin-left: 0; }
        .ledger-photos-label {
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .ledger-photo-modal { border: 0; border-radius: 18px; overflow: hidden; }
        .ledger-photo-header {
            background: #2c2a26;
            color: #fff;
            border: 0;
            padding: 18px 22px;
        }
        .ledger-photo-kicker {
            color: #c2a15a;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .ledger-photo-header .modal-title { font-weight: 700; }
        .ledger-photo-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
        }
        .ledger-photo-tab {
            border: 1px solid #e6e3dc;
            background: #f7f5f0;
            color: #3d3a34;
            border-radius: 999px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 700;
        }
        .ledger-photo-tab.active {
            background: #2c2a26;
            border-color: #2c2a26;
            color: #fff;
        }
        .ledger-photo-section { margin-bottom: 22px; }
        .ledger-photo-section h6 {
            margin: 0 0 10px;
            font-size: 13px;
            font-weight: 800;
            color: #2c2a26;
        }
        .ledger-photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
        }
        .ledger-photo-card {
            border: 0;
            padding: 0;
            background: #f4f1ea;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 18px rgba(44, 42, 38, 0.08);
        }
        .ledger-photo-card img {
            width: 100%;
            height: 140px;
            object-fit: cover;
            display: block;
            transition: transform .2s ease;
        }
        .ledger-photo-card:hover img { transform: scale(1.04); }
        .ledger-photo-empty {
            padding: 18px;
            border: 1px dashed #d8d3c8;
            border-radius: 12px;
            color: #6f6a63;
            background: #faf9f6;
        }
        .ledger-lightbox {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(20, 18, 16, .88);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }
        .ledger-lightbox[hidden] { display: none !important; }
        .ledger-lightbox img {
            max-width: min(920px, 90vw);
            max-height: 82vh;
            border-radius: 12px;
            box-shadow: 0 20px 50px rgba(0,0,0,.4);
        }
        .ledger-lightbox-close,
        .ledger-lightbox-nav {
            position: absolute;
            border: 0;
            background: rgba(255,255,255,.12);
            color: #fff;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            font-size: 28px;
            line-height: 1;
        }
        .ledger-lightbox-close { top: 18px; right: 18px; }
        .ledger-lightbox-nav.prev { left: 18px; }
        .ledger-lightbox-nav.next { right: 18px; }
        .ledger-lightbox-caption {
            position: absolute;
            bottom: 18px;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
        }
    </style>
@endsection

@section('js')
    <script>
        (function () {
            const modalEl = document.getElementById('ledgerImagesModal');
            if (!modalEl) return;

            const modal = new bootstrap.Modal(modalEl);
            const titleEl = document.getElementById('ledgerImagesModalTitle');
            const tabsEl = document.getElementById('ledgerPhotoTabs');
            const bodyEl = document.getElementById('ledgerPhotoBody');
            const lightbox = document.getElementById('ledgerLightbox');
            const lightboxImage = document.getElementById('ledgerLightboxImage');
            const lightboxCaption = document.getElementById('ledgerLightboxCaption');
            let gallery = [];
            let galleryIndex = 0;

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (char) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char];
                });
            }

            function renderGroups(groups, activeIndex) {
                tabsEl.innerHTML = groups.map(function (group, index) {
                    return '<button type="button" class="ledger-photo-tab' + (index === activeIndex ? ' active' : '') + '" data-tab="' + index + '">'
                        + escapeHtml(group.label) + ' (' + (group.items || []).length + ')</button>';
                }).join('');

                bodyEl.innerHTML = groups.map(function (group, index) {
                    const items = group.items || [];
                    const cards = items.length
                        ? '<div class="ledger-photo-grid">' + items.map(function (item) {
                            return '<button type="button" class="ledger-photo-card" data-src="' + escapeHtml(item.src) + '" data-caption="' + escapeHtml(group.label) + '">'
                                + '<img src="' + escapeHtml(item.src) + '" alt="' + escapeHtml(item.caption || group.label) + '">'
                                + '</button>';
                        }).join('') + '</div>'
                        : '<div class="ledger-photo-empty">No photos uploaded.</div>';

                    return '<div class="ledger-photo-section" data-section="' + index + '"' + (activeIndex === null || index === activeIndex ? '' : '') + '>'
                        + '<h6>' + escapeHtml(group.label) + '</h6>' + cards + '</div>';
                }).join('');

                gallery = [];
                groups.forEach(function (group) {
                    (group.items || []).forEach(function (item) {
                        gallery.push({ src: item.src, caption: group.label });
                    });
                });
            }

            function showLightbox(index) {
                if (!gallery.length) return;
                galleryIndex = (index + gallery.length) % gallery.length;
                lightboxImage.src = gallery[galleryIndex].src;
                lightboxCaption.textContent = gallery[galleryIndex].caption + ' · ' + (galleryIndex + 1) + ' / ' + gallery.length;
                lightbox.hidden = false;
            }

            document.querySelectorAll('.ledger-photos-btn').forEach(function (button) {
                button.addEventListener('click', function () {
                    const groups = JSON.parse(button.getAttribute('data-groups') || '[]');
                    titleEl.textContent = button.dataset.bill + ' · ' + button.dataset.stage;
                    renderGroups(groups, 0);
                    modal.show();
                });
            });

            tabsEl.addEventListener('click', function (event) {
                const tab = event.target.closest('.ledger-photo-tab');
                if (!tab) return;
                tabsEl.querySelectorAll('.ledger-photo-tab').forEach(function (el) { el.classList.remove('active'); });
                tab.classList.add('active');
                const section = bodyEl.querySelector('[data-section="' + tab.dataset.tab + '"]');
                if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });

            bodyEl.addEventListener('click', function (event) {
                const card = event.target.closest('.ledger-photo-card');
                if (!card) return;
                const index = gallery.findIndex(function (item) { return item.src === card.dataset.src; });
                showLightbox(index < 0 ? 0 : index);
            });

            lightbox.querySelector('.ledger-lightbox-close').addEventListener('click', function () { lightbox.hidden = true; });
            lightbox.querySelector('.prev').addEventListener('click', function () { showLightbox(galleryIndex - 1); });
            lightbox.querySelector('.next').addEventListener('click', function () { showLightbox(galleryIndex + 1); });
            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox) lightbox.hidden = true;
            });
            document.addEventListener('keydown', function (event) {
                if (lightbox.hidden) return;
                if (event.key === 'Escape') lightbox.hidden = true;
                if (event.key === 'ArrowLeft') showLightbox(galleryIndex - 1);
                if (event.key === 'ArrowRight') showLightbox(galleryIndex + 1);
            });
        })();
    </script>
@endsection
