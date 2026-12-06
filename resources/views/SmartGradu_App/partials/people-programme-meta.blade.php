{{--
	Programme meta line for people lists.
	When short code equals study level (e.g. PhD), show only PhD.
	Otherwise: SHORT · Study Level [· Year]
--}}
@php
	$progShort = trim((string) ($programmeShort ?? $row->programme_short ?? ''));
	$progLevel = trim((string) ($studyLevel ?? $row->study_level ?? ''));
	$year = trim((string) ($yearOfStudy ?? $row->year_of_study ?? ''));

	if ($progShort !== '' && strcasecmp($progShort, $progLevel) === 0) {
		$progMeta = $progShort;
	} else {
		$progMeta = $progShort;
		if ($progLevel !== '') {
			$progMeta .= ($progMeta !== '' ? ' · ' : '').$progLevel;
		}
	}
	if ($year !== '' && ! empty($showYear)) {
		$progMeta .= ($progMeta !== '' ? ' · ' : '').$year;
	}
@endphp
<span class="{{ $metaClass ?? 'sg-people-meta' }}">{{ $progMeta }}</span>
