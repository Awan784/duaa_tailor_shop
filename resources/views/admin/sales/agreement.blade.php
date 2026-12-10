@php
    $customer = $sale->customer;
    $products = $sale->getProducts() ?? [];
    $cashReceived = (float) $sale->ledgerAmount();
    $stitchingCost = (float) ($sale->workLogs ?? collect())
        ->where('status', 'completed')
        ->sum('price');
    $invoiceTotal = (float) $sale->net_total + $stitchingCost;
    $balanceDue = max(0, $invoiceTotal - $cashReceived);
    $orderDate = $sale->created_at ? $sale->created_at->format('d-m-Y') : '-';
    $deliveryDate = $sale->date ? \Carbon\Carbon::parse($sale->date)->format('d-m-Y') : '-';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agreement / Invoice - {{ $sale->bill_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Naskh+Arabic:wght@600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('sales.index') }}">Back to Sales</a>
    </div>

    <div class="sheet">
        <img class="sheet-bg" src="{{ asset('admin-assets/img/pdf/bg.png') }}" alt="">
        <img class="sheet-border sheet-border-left" src="{{ asset('admin-assets/img/pdf/left-right-border.png') }}" alt="">
        <img class="sheet-border sheet-border-right" src="{{ asset('admin-assets/img/pdf/left-right-border.png') }}" alt="">

        <div class="sheet-inner">
            <div class="top-content">
                <div class="logo">
                    <img src="{{ asset('admin-assets/img/pdf/logo.png') }}" alt="Duaa Groups">
                </div>
                <div class="right-text-img">
                    <div class="company-name-ar">شركة دعاء</div>
                    <div class="company-name-en">Duaa Company</div>
                </div>
            </div>

            <div class="main-content">
                <div class="doc-title">
                    AGREEMENT / INVOICE<br>
                    <span>اتفاقية / فاتورة</span>
                </div>

                <div class="top-split">
                    <section class="box">
                        <div class="box-head">
                            <h2>CUSTOMER INFORMATION<span class="ar">معلومات العميل</span></h2>
                        </div>
                        <div class="box-body">
                            <div class="field">
                                <div class="label">Customer Name<span class="ar-sub">اسم العميل</span></div>
                                <div class="value">
                                    {{ $customer->name ?? '-' }}
                                    @if(!empty($customer?->name_ar))
                                        <span class="ar-val">{{ $customer->name_ar }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="field">
                                <div class="label">Mobile Number<span class="ar-sub">رقم الجوال</span></div>
                                <div class="value">{{ $customer->phone ?? '-' }}</div>
                            </div>
                            <div class="field">
                                <div class="label">Date<span class="ar-sub">التاريخ</span></div>
                                <div class="value">{{ $orderDate }}</div>
                            </div>
                        </div>
                    </section>

                    <section class="box">
                        <div class="box-head">
                            <h2>ORDER DETAILS<span class="ar">تفاصيل الطلب</span></h2>
                        </div>
                        <div class="box-body">
                            <div class="field">
                                <div class="label">Order Number<span class="ar-sub">رقم الطلب</span></div>
                                <div class="value">{{ $sale->bill_no ?: '-' }}</div>
                            </div>
                            <div class="field">
                                <div class="label">Delivery Date<span class="ar-sub">تاريخ التسليم</span></div>
                                <div class="value">{{ $deliveryDate }}</div>
                            </div>
                            <div class="field">
                                <div class="label">Status<span class="ar-sub">الحالة</span></div>
                                <div class="value">{{ $sale->status ?: '-' }}</div>
                            </div>
                            <div class="field">
                                <div class="label">Special Instructions<span class="ar-sub">تعليمات خاصة</span></div>
                                <div class="value">{{ $sale->description ?: '-' }}</div>
                            </div>
                        </div>
                    </section>
                </div>

                <h2>ITEMS<br><span class="ar">الأصناف</span></h2>
                <table class="items">
                    <thead>
                        <tr>
                            <th class="center" style="width:7%;">No<br><span class="ar-th">م</span></th>
                            <th style="width:34%;">Description<br><span class="ar-th">الوصف</span></th>
                            <th class="center" style="width:14%;">SKU<br><span class="ar-th">الرمز</span></th>
                            <th class="center" style="width:12%;">Qty<br><span class="ar-th">الكمية</span></th>
                            <th class="center" style="width:15%;">Rate<br><span class="ar-th">السعر</span></th>
                            <th class="right" style="width:18%;">Total<br><span class="ar-th">الإجمالي</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $itemNo = 0; @endphp
                        @forelse ($products as $key => $product)
                            @php $itemNo++; @endphp
                            <tr>
                                <td class="center">{{ $itemNo }}</td>
                                <td>{{ $product['name'] ?? '-' }}</td>
                                <td class="center">{{ $product['sku'] ?? '-' }}</td>
                                <td class="center">{{ $product['quantity'] ?? 0 }}</td>
                                <td class="center">{{ number_format((float) ($product['unit_price'] ?? 0), 2) }}</td>
                                <td class="right">{{ number_format((float) ($product['quantity'] ?? 0) * (float) ($product['unit_price'] ?? 0), 2) }}</td>
                            </tr>
                        @empty
                            @if($stitchingCost <= 0)
                                <tr>
                                    <td colspan="6" class="center muted">No items found<br><span class="ar-th">لا توجد أصناف</span></td>
                                </tr>
                            @endif
                        @endforelse
                        @if($stitchingCost > 0)
                            @php $itemNo++; @endphp
                            <tr>
                                <td class="center">{{ $itemNo }}</td>
                                <td>
                                    Stitching Cost
                                    <span class="ar-th">تكلفة الخياطة (قص + خياطة + فحص)</span>
                                </td>
                                <td class="center">-</td>
                                <td class="center">1</td>
                                <td class="center">{{ number_format($stitchingCost, 2) }}</td>
                                <td class="right">{{ number_format($stitchingCost, 2) }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <div class="mid-split">
                    <section class="box desc-box">
                        <div class="box-head">
                            <h2>DESCRIPTION<span class="ar">الوصف / الملاحظات</span></h2>
                        </div>
                        <div class="box-body">
                            <div class="desc-text">
                                {{ !empty($sale->description) ? $sale->description : '-' }}
                            </div>
                        </div>
                    </section>

                    <div class="totals">
                        <div class="t-row">
                            <span>Subtotal<span class="ar-sub">المجموع الفرعي</span></span>
                            <strong>{{ number_format((float) $sale->sub_total, 2) }}</strong>
                        </div>
                        <div class="t-row">
                            <span>Labour Cost<span class="ar-sub">تكلفة الخياطة</span></span>
                            <strong>{{ number_format((float) $sale->labour_cost, 2) }}</strong>
                        </div>
                        <div class="t-row">
                            <span>Stitching Cost<span class="ar-sub">تكلفة القص/الخياطة/الفحص</span></span>
                            <strong>{{ number_format($stitchingCost, 2) }}</strong>
                        </div>
                        <div class="t-row">
                            <span>Discount<span class="ar-sub">الخصم</span></span>
                            <strong>{{ number_format((float) $sale->discount, 2) }}</strong>
                        </div>
                        <div class="t-row grand">
                            <span>Total Amount<span class="ar-sub">المبلغ الإجمالي</span></span>
                            <strong>SAR {{ number_format($invoiceTotal, 2) }}</strong>
                        </div>
                        <div class="t-row">
                            <span>Advance Paid<span class="ar-sub">العربون المدفوع</span></span>
                            <strong>SAR {{ number_format($cashReceived, 2) }}</strong>
                        </div>
                        <div class="t-row">
                            <span>Balance Due<span class="ar-sub">المبلغ المتبقي</span></span>
                            <strong>SAR {{ number_format($balanceDue, 2) }}</strong>
                        </div>
                    </div>
                </div>

                <h2>TERMS &amp; CONDITIONS<br><span class="ar">الشروط والأحكام</span></h2>
                <ol class="terms">
                    <li>
                        The customer confirms that all measurements are correct before stitching begins.
                        <span class="ar-term">يؤكد العميل أن جميع المقاسات صحيحة قبل بدء الخياطة.</span>
                    </li>
                    <li>
                        The customer confirms that the selected design and instructions are final.
                        <span class="ar-term">يؤكد العميل أن التصميم والتعليمات المختارة نهائية.</span>
                    </li>
                    <li>
                        One alteration due to a tailoring mistake will be provided free of charge.
                        <span class="ar-term">يتم تقديم تعديل واحد مجانًا في حال وجود خطأ من الورشة.</span>
                    </li>
                    <li>
                        Additional alterations requested by the customer may incur extra charges.
                        <span class="ar-term">قد تترتب رسوم إضافية على التعديلات الإضافية التي يطلبها العميل.</span>
                    </li>
                    <li>
                        If fabric is supplied by the customer, the shop is not responsible for defects, shrinkage, fading, or color bleeding.
                        <span class="ar-term">إذا تم توفير القماش من قبل العميل، فإن المحل غير مسؤول عن العيوب أو الانكماش أو البهتان أو نزول اللون.</span>
                    </li>
                    <li>
                        Advance payment is non-refundable after cutting or stitching begins.
                        <span class="ar-term">العربون غير قابل للاسترداد بعد بدء القص أو الخياطة.</span>
                    </li>
                    <li>
                        Full payment must be made before or at the time of delivery.
                        <span class="ar-term">يجب سداد كامل المبلغ قبل أو عند التسليم.</span>
                    </li>
                    <li>
                        Custom-made garments are generally non-refundable except in the case of a proven tailoring defect.
                        <span class="ar-term">الملابس المخيطة حسب الطلب غير قابلة للاسترداد عمومًا إلا في حال ثبوت عيب في الخياطة.</span>
                    </li>
                    <li>
                        Orders not collected within ninety (90) days may be disposed of without further liability.
                        <span class="ar-term">الطلبات التي لا يتم استلامها خلال تسعين (90) يومًا قد يتم التخلص منها دون أي مسؤولية إضافية.</span>
                    </li>
                    <li>
                        Delivery dates are estimates and may be affected by workload, holidays, or circumstances beyond the shop's control.
                        <span class="ar-term">تواريخ التسليم تقديرية وقد تتأثر بحجم العمل أو الإجازات أو ظروف خارجة عن سيطرة المحل.</span>
                    </li>
                </ol>

                <div class="signs">
                    <div>
                        <div class="sign-line"></div>
                        <div>Customer Signature<span class="ar-sub">توقيع العميل</span></div>
                    </div>
                    <div>
                        <div class="sign-line"></div>
                        <div>Authorized Signature<span class="ar-sub">التوقيع المعتمد</span></div>
                    </div>
                </div>
            </div>

            <div class="footer-content">
                <div class="footer-line">C.R 2050187860 - VAT / 312267139400003 - Mobile : +966507388333 - +966556316345</div>
                <div class="footer-line">Address : Building : 7614 - Prince Bandar Ibn Abdulaziz - Al Khubar Ash Shamaliyah Dist - 34426 Al Khobar</div>
                <div class="footer-line">Email : info@duaagroups.com</div>
                <div class="footer-line">www.duaagroups.com</div>
            </div>
        </div>
    </div>

    <style>
        * { box-sizing: border-box; }
        html, body {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            color: #1c2430;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        @page { size: A4 portrait; margin: 0 !important; }
        .no-print {
            width: 210mm;
            margin: 12px auto;
            display: flex;
            gap: 10px;
        }
        .no-print button,
        .no-print a {
            border: 0;
            background: #1c2838;
            color: #fff;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }
        .sheet {
            position: relative;
            width: 100%;
            max-width: 100%;
            min-height: 297mm;
            margin: 0 !important;
            background: #fff;
            overflow: hidden;
        }
        .sheet-bg {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            width: 100% !important;
            height: 100% !important;
            z-index: 0;
            object-fit: fill;
            display: block;
        }
        .sheet-border {
            position: absolute;
            top: 0; bottom: 0;
            width: 14mm;
            height: 100% !important;
            z-index: 1;
            display: block;
            object-fit: fill;
        }
        .sheet-border-left { left: 0; }
        .sheet-border-right {
            right: 0;
            left: auto;
            transform: rotate(180deg);
            transform-origin: center center;
        }
        .sheet-inner {
            position: relative;
            z-index: 2;
            min-height: 297mm;
            padding: 6mm 15mm 4mm;
            display: flex;
            flex-direction: column;
            width: 100%;
        }
        .top-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2px;
            width: 100%;
        }
        .top-content .logo img { max-width: 84px; height: auto; }
        .right-text-img { text-align: right; line-height: 1.15; padding-top: 2px; }
        .company-name-ar {
            font-size: 24px;
            font-weight: 700;
            color: #6b4423;
            font-family: "Noto Naskh Arabic", "Traditional Arabic", Arial, sans-serif;
            margin-bottom: 2px;
        }
        .company-name-en {
            font-size: 18px;
            font-weight: 700;
            color: #8b6914;
            letter-spacing: 0.5px;
        }
        .main-content { flex: 1; width: 100%; padding-top: 2px; }
        .doc-title {
            text-align: center;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.8px;
            margin: 2px 0 6px;
            line-height: 1.25;
        }
        .doc-title span,
        h2 .ar,
        .ar-sub,
        .ar-th,
        .ar-val,
        .ar-term {
            font-family: "Noto Naskh Arabic", "Traditional Arabic", Arial, sans-serif;
        }
        .doc-title span {
            font-size: 14px;
            letter-spacing: 0;
        }
        h2 {
            margin: 6px 0 4px;
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 0.2px;
            line-height: 1.2;
        }
        h2 .ar {
            display: block;
            font-weight: 700;
            font-size: 11px;
            color: #6b4423;
            margin-top: 0;
        }
        .box {
            border: 1.5px solid #c4a574;
            border-radius: 8px;
            overflow: hidden;
            background: rgba(255,255,255,0.82);
        }
        .box-head {
            background: linear-gradient(90deg, #6b4423 0%, #8b6914 100%);
            padding: 4px 8px;
        }
        .box-head h2 {
            margin: 0;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.3px;
            line-height: 1.2;
            color: #fff;
        }
        .box-head h2 .ar {
            display: block;
            font-weight: 600;
            font-size: 10.5px;
            color: #f6ead6;
            margin-top: 0;
        }
        .box-body {
            padding: 6px 8px 5px;
        }
        .top-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            align-items: stretch;
            margin-bottom: 2px;
        }
        .top-split .box { height: 100%; }
        .field { margin-bottom: 5px; }
        .field:last-child { margin-bottom: 0; }
        .field .label {
            font-size: 9.5px;
            font-weight: 800;
            color: #5c4a38;
            line-height: 1.15;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }
        .ar-sub {
            display: block;
            font-size: 10px;
            font-weight: 600;
            color: #6b4423;
            line-height: 1.1;
            margin-top: 0;
            text-transform: none;
            letter-spacing: 0;
        }
        .field .value {
            font-size: 11.5px;
            font-weight: 700;
            color: #1c2430;
            background: #fffaf3;
            border: 1px solid #e2d2b4;
            border-radius: 5px;
            padding: 3px 6px;
            min-height: 20px;
            word-break: break-word;
        }
        .field .value .ar-val {
            display: block;
            font-size: 11.5px;
            color: #5a3418;
            font-weight: 700;
            margin-top: 1px;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin: 1px 0 5px;
        }
        table.items thead th {
            background: #6b4423;
            color: #fff;
            font-size: 9.5px;
            font-weight: 800;
            text-align: left;
            padding: 4px 5px;
            line-height: 1.15;
        }
        table.items thead th .ar-th,
        table.items td .ar-th {
            display: block;
            font-weight: 600;
            font-size: 9.5px;
            opacity: 0.92;
        }
        table.items thead th.center { text-align: center; }
        table.items thead th.right { text-align: right; }
        table.items tbody td {
            padding: 4px 5px;
            font-size: 10.5px;
            border-bottom: 1px solid #e6d7bf;
            vertical-align: middle;
            background: rgba(255,255,255,0.72);
        }
        table.items tbody tr:nth-child(even) td {
            background: rgba(246, 234, 214, 0.55);
        }
        table.items td.center { text-align: center; }
        table.items td.right { text-align: right; font-weight: 700; }
        table.items td.muted { color: #6b7380; padding: 10px; }
        .mid-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            align-items: stretch;
            margin: 2px 0 5px;
        }
        .desc-box { height: 100%; }
        .desc-text {
            font-size: 11px;
            font-weight: 600;
            color: #1c2430;
            line-height: 1.35;
            min-height: 72px;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .totals {
            width: 100%;
            margin-left: 0;
            border: 1px solid #c4a574;
            border-radius: 7px;
            padding: 4px 7px;
            background: rgba(255,255,255,0.78);
            margin-bottom: 0;
        }
        .t-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            font-size: 10.5px;
            margin-bottom: 2px;
            color: #1c2430;
        }
        .t-row > span {
            font-weight: 700;
            line-height: 1.15;
        }
        .t-row strong {
            font-weight: 700;
            white-space: nowrap;
            padding-top: 1px;
        }
        .t-row.grand {
            margin-top: 3px;
            padding-top: 4px;
            border-top: 1px solid #c4a574;
            font-size: 12px;
        }
        .t-row.grand span,
        .t-row.grand strong { font-weight: 800; }
        .terms {
            margin: 0;
            padding-left: 15px;
            font-size: 9px;
            line-height: 1.22;
        }
        .terms li { margin-bottom: 2px; }
        .ar-term {
            display: block;
            color: #5a3418;
            font-size: 9.5px;
            font-weight: 600;
            margin-top: 0;
            direction: rtl;
            text-align: right;
        }
        .signs {
            display: flex;
            justify-content: space-between;
            gap: 40px;
            margin-top: 8px;
            font-size: 10.5px;
            font-weight: 700;
        }
        .signs > div { width: 42%; }
        .sign-line {
            border-bottom: 1px solid #1c2430;
            height: 18px;
            margin-bottom: 2px;
        }
        .footer-content {
            margin-top: 5px !important;
            padding: 4px 4px;
            border-top: 2px solid #7d4a24;
            border-bottom: 2px solid #7d4a24;
            color: #7d4a24;
            font-size: 9.5px;
            line-height: 14px;
            font-weight: 700;
            text-align: center;
            width: 100%;
        }
        .footer-content .footer-line { display: block; color: #7d4a24; font-weight: 700; }
        @media print {
            .no-print { display: none !important; }
            html, body {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }
            .sheet {
                width: 100% !important;
                min-height: 297mm;
                box-shadow: none !important;
            }
            .sheet-bg, .sheet-border { min-height: 297mm; }
            .sheet-inner { min-height: 297mm; }
        }
        @media screen {
            body { padding: 0 0 16px !important; background: #e5e7eb !important; }
            .sheet {
                width: 210mm;
                margin: 0 auto !important;
                box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            }
        }
    </style>

    <script>
        window.onload = function () {
            window.print();
        };
    </script>
</body>
</html>
