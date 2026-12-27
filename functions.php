<?php
// functions.php

// Turns a number into text: 6 becomes "6 weeks", 1 becomes "1 week".
function formatDuration($weeks) {
    return $weeks === 1 ? "1 week" : $weeks . " weeks";
}

// Keeps only the courses that have the given level 
function getCoursesByLevel($courses, $level) {
    return array_filter(
        $courses,
        fn($course) => $course["category"]["Level"] === $level
    );
}

// Builds a list of short text lines like "Mathematics (5 weeks)".
function getCourseSummaries($courses) {
    return array_map(
        fn($course) => $course["title"] . " (" . $course["category"]["Length"] . ")",
        $courses
    );
}

// Adds up the weeks of all courses and returns one number.
function getTotalWeeks($courses) {
    return array_reduce(
        $courses,
        fn($total, $course) => $total + (int) $course["category"]["Length"],
        0
    );
}
