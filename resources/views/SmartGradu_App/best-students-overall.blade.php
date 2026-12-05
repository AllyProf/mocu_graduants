@extends('SmartGradu_App.layouts.app')

@section('title', 'Overall Best Students | ' . config('app.name'))

@section('content')
@php
	$total = $students->count();
@endphp
<section class="sg-page-top sg-hero-best sg-app-pagehead">
	<div class="container">
		<div class="sg-pagehead-bar">
			<a href="{{ route('best-students') }}" class="sg-back" aria-label="Go back">
				<i class="fa fa-angle-left" aria-hidden="true"></i>
			</a>
			<div class="sg-section-title">
				<span class="sg-caption" data-i18n="captionBest">Top Performers</span>
				<h1 class="sg-pagehead-title-wrap" data-i18n="overallBest">Overall Best Students</h1>
			</div>
			<div class="sg-pagehead-actions">
				@include('SmartGradu_App.partials.page-pdf', ['pdfUrl' => route('best-students.overall.pdf')])
			</div>
		</div>
	</div>
</section>

<section class="sg-section sg-list-page sg-best-page">
	<div
		class="container"
		data-voice-root
	>
		@if($students->isEmpty())
			<div class="sg-empty">
				<p data-i18n="noBestYet">Best students will appear here soon.</p>
			</div>
		@else
			<div class="sg-list-summary">
				<span class="sg-list-summary-icon"><i class="fa fa-trophy"></i></span>
				<div class="sg-list-summary-main">
					<strong data-i18n="overallList">Overall Winners</strong>
					<span><span data-i18n="showing">Showing</span> <b>{{ $total }}</b> <span data-i18n="of">of</span> <b>{{ $total }}</b></span>
				</div>
			</div>

			@include('SmartGradu_App.partials.list-voice')

			<div class="sg-best-overall-grid">
				@foreach($students as $index => $student)
					@php
						$gender = strtolower(trim((string) ($student->gender ?? '')));
						$isFemale = $gender === 'female' || $gender === 'f';
						$genderMark = $isFemale ? 'F' : 'M';
						$accent = ($index % 6) + 1;
					@endphp
					<article
						class="sg-best-card sg-best-card-accent-{{ $accent }}"
						data-voice-item
						data-name="{{ $student->full_name }}"
					>
						<div class="sg-best-thumb {{ $isFemale ? 'is-female' : 'is-male' }}">
							@if(!empty($student->image))
								<img src="{{ asset($student->image) }}" alt="" loading="lazy">
							@elseif($isFemale)
								<img class="sg-best-fa-svg" src="{{ asset('SmartGradu_App/assets/img/fa-user-graduate.svg') }}" alt="" loading="lazy">
							@else
								<i class="fa fa-graduation-cap" aria-hidden="true"></i>
							@endif
							<span class="sg-best-sex {{ $isFemale ? 'is-female' : 'is-male' }}" aria-label="{{ $student->gender }}">{{ $genderMark }}</span>
						</div>
						<div class="sg-best-copy">
							<strong class="sg-best-name" data-voice-name>{{ $student->full_name }}</strong>
							@php
								$progShort = trim((string) ($student->programme_short ?? ''));
								$progLevel = trim((string) ($student->study_level ?? ''));
								$progName = trim((string) ($student->programme ?? ''));
								if ($progShort !== '' && strcasecmp($progShort, $progLevel) === 0 && $progName !== '') {
									$progMeta = $progShort . ' · ' . $progName;
								} else {
									$progMeta = $progShort;
									if ($progLevel !== '') {
										$progMeta .= ($progMeta !== '' ? ' · ' : '') . $progLevel;
									}
								}
							@endphp
							<span class="sg-best-meta">{{ $progMeta }}</span>
						</div>
					</article>
				@endforeach
			</div>
		@endif
	</div>
</section>
@endsection
