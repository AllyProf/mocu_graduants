@extends('SmartGradu_App.layouts.app')

@section('title', 'Best Students | ' . config('app.name'))

@section('content')
<section class="sg-page-top sg-hero-best sg-app-pagehead">
	<div class="container">
		<div class="sg-pagehead-bar">
			@include('SmartGradu_App.partials.page-back')
			<div class="sg-section-title">
				<span class="sg-caption" data-i18n="captionBest">Top Performers</span>
				<h1 data-i18n="bestStudents">Best Students</h1>
			</div>
			<div class="sg-pagehead-actions">
				@include('SmartGradu_App.partials.page-pdf', ['pdfUrl' => route('best-students.pdf')])
			</div>
		</div>
	</div>
</section>

<section class="sg-section">
	<div class="container" data-best-root data-voice-root>
		@if($students->isEmpty())
			<div class="sg-empty">
				<p data-i18n="noBestYet">Best students will appear here soon.</p>
			</div>
		@else
			@include('SmartGradu_App.partials.list-voice')

			<div class="sg-list-search-row sg-best-search-row">
				<div class="sg-list-search sg-list-search-tw">
					<i class="fa fa-search" aria-hidden="true"></i>
					<div class="sg-search-ghost" data-typewriter-ghost aria-hidden="true">
						<span class="sg-search-prefix" data-i18n="searchPrefix">Search:</span>
						<span class="sg-search-tw" data-typewriter-text></span>
					</div>
					<input
						type="text"
						id="best_q"
						class="form-control"
						data-best-q
						data-typewriter
						data-i18n-placeholder="searchName"
						placeholder=""
						autocomplete="off"
					>
				</div>
				<button type="button" class="sg-list-clear" data-best-clear data-i18n="clear">Clear</button>
			</div>

			<div class="sg-best-tabs" role="tablist" aria-label="Study levels">
				<button type="button" class="sg-best-tab is-active" data-best-tab="" role="tab" aria-selected="true" data-i18n="allLevels">All levels</button>
				@foreach($levels as $level)
					<button type="button" class="sg-best-tab" data-best-tab="{{ $level }}" role="tab" aria-selected="false">{{ $level }}</button>
				@endforeach
			</div>

			<div class="sg-best-list is-cards" data-best-list>
				@foreach($students as $student)
					@php
						$isOverall = ($student->best_award ?? '') === 'overall';
						$gender = strtolower(trim((string) ($student->gender ?? '')));
						$isFemale = $gender === 'female' || $gender === 'f';
					@endphp
					<article
						class="sg-best-card"
						data-best-item
						data-filter-item
						data-voice-item
						data-level="{{ $student->study_level }}"
						data-search="{{ $student->full_name }} {{ $student->registration_number ?? '' }} {{ $student->programme }} {{ $student->programme_short }} {{ $student->gender }}"
					>
						<div class="sg-best-thumb {{ $isFemale ? 'is-female' : 'is-male' }}" aria-hidden="true">
							@if(!empty($student->image))
								<img src="{{ asset($student->image) }}" alt="" loading="lazy">
							@elseif($isFemale)
								{{-- fa-user-graduate --}}
								<img class="sg-best-fa-svg" src="{{ asset('SmartGradu_App/assets/img/fa-user-graduate.svg') }}" alt="" loading="lazy">
							@else
								{{-- fa-graduation-cap --}}
								<i class="fa fa-graduation-cap" aria-hidden="true"></i>
							@endif
							<span class="sg-best-gender-badge" title="{{ $student->gender }}">{{ $isFemale ? 'F' : 'M' }}</span>
						</div>
						<div class="sg-best-copy">
							<strong class="sg-best-name" data-voice-name>{{ $student->full_name }}</strong>
							@if(!empty($student->registration_number))
								<span class="sg-people-reg">{{ $student->registration_number }}</span>
							@endif
							<span class="sg-best-meta">{{ $student->programme_short }} · {{ $student->study_level }}</span>
							@if($isOverall)
								<span class="sg-people-award" data-i18n="overall">Overall</span>
							@endif
						</div>
					</article>
				@endforeach
			</div>

			<div class="sg-empty" data-best-empty style="display:none;">
				<p data-i18n="noBestMatch">No best students match your filters.</p>
			</div>
		@endif
	</div>
</section>
@endsection

@push('scripts')
<script>
(function () {
	var root = document.querySelector("[data-best-root]");
	if (!root) return;

	var tabs = root.querySelectorAll("[data-best-tab]");
	var items = root.querySelectorAll("[data-best-item]");
	var empty = root.querySelector("[data-best-empty]");
	var qEl = root.querySelector("[data-best-q]");
	var clearBtn = root.querySelector("[data-best-clear]");
	var activeLevel = "";

	function normalize(value) {
		return String(value || "").toLowerCase().trim();
	}

	function applyFilters() {
		var q = normalize(qEl && qEl.value);
		var shown = 0;

		items.forEach(function (item) {
			var level = item.getAttribute("data-level") || "";
			var search = normalize(item.getAttribute("data-search"));
			var matchLevel = !activeLevel || level === activeLevel;
			var matchQuery = !q || search.indexOf(q) !== -1;
			var match = matchLevel && matchQuery;
			item.style.display = match ? "" : "none";
			if (match) shown += 1;
		});

		if (empty) empty.style.display = shown ? "none" : "";
	}

	tabs.forEach(function (tab) {
		tab.addEventListener("click", function () {
			activeLevel = tab.getAttribute("data-best-tab") || "";
			tabs.forEach(function (btn) {
				var active = btn === tab;
				btn.classList.toggle("is-active", active);
				btn.setAttribute("aria-selected", active ? "true" : "false");
			});
			applyFilters();
		});
	});

	if (qEl) {
		qEl.addEventListener("input", applyFilters);
	}

	if (clearBtn) {
		clearBtn.addEventListener("click", function () {
			if (qEl) qEl.value = "";
			applyFilters();
			if (qEl) qEl.focus();
		});
	}
})();
</script>
@endpush
