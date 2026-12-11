@extends('work.layout')
@section('title', 'My Jobs')

@section('content')
    @php
        $stage = $user->workerStage();
        $allStages = count($user->workerStages()) > 1;
        $stageTag = match ($stage) {
            'cutter' => 'tag-stage-cutter',
            'stitcher' => 'tag-stage-stitcher',
            'checker' => 'tag-stage-checker',
            default => 'tag-pending',
        };
    @endphp

    <div class="hero-card">
        <div class="tag-row">
            <span class="tag tag-role">{{ $user->roleLabel() }}</span>
            <span class="tag {{ $stageTag }}">{{ $allStages ? 'All Stages' : ucfirst($stage ?? 'Work') . ' Stage' }}</span>
            <span class="tag tag-pending">{{ $jobs->count() }} Open</span>
        </div>
        <h2>Hello, {{ explode(' ', $user->name)[0] }}</h2>
        <p class="muted">Jobs waiting for you today. Tap Open Job to start.</p>
        <div class="steps">
            <div class="step {{ !$allStages ? ($stage === 'cutter' ? 'active' : ($stage !== 'cutter' ? 'done' : '')) : '' }}">Cut</div>
            <div class="step {{ !$allStages ? ($stage === 'stitcher' ? 'active' : ($stage === 'checker' ? 'done' : '')) : '' }}">Stitch</div>
            <div class="step {{ !$allStages && $stage === 'checker' ? 'active' : '' }}">Check</div>
        </div>
        <a href="{{ route('work.history') }}" class="btn btn-outline" style="margin-top:14px;">📋 My Job History</a>
    </div>

    @forelse($jobs as $job)
        @php
            $jobTag = match ($job->current_stage) {
                'cutter' => 'tag-stage-cutter',
                'stitcher' => 'tag-stage-stitcher',
                'checker' => 'tag-stage-checker',
                'work_completed' => 'tag-stage-done',
                default => 'tag-pending',
            };
        @endphp
        <div class="card job-card">
            <div class="tag-row">
                <span class="tag {{ $jobTag }}">{{ $job->stageLabel() }}</span>
                <span class="tag tag-bill">{{ $job->sale->bill_no ?? ('#'.$job->sale_id) }}</span>
                @if($job->sale->date)
                    <span class="tag tag-date">{{ $job->sale->date }}</span>
                @endif
            </div>
            <h3>{{ $job->sale->customer->name ?? 'Customer' }}</h3>
            <div class="meta-row">
                <div class="meta-box">
                    <span>Bill No</span>
                    <strong>{{ $job->sale->bill_no ?? '-' }}</strong>
                </div>
                <div class="meta-box">
                    <span>Sale Status</span>
                    <strong>{{ $job->sale->status ?? '-' }}</strong>
                </div>
            </div>
            <a href="{{ route('work.show', $job->id) }}" class="btn btn-primary" style="margin-top:14px;">Open Job →</a>
        </div>
    @empty
        <div class="card empty-state">
            <div class="big">✓</div>
            <h2>No jobs right now</h2>
            <div class="muted">When admin assigns work, it will show here.</div>
        </div>
    @endforelse
@endsection
