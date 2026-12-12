<?php

/*
 * Plain-words messages for public/js/code-check.js: what is wrong and where, for a beginner.
 * :line, :tag, :word, :suggestion, :value, :property, :name and :example are filled in by the script.
 */
return [
    'line' => 'Line :line',
    'looks_good' => 'Nice! Your change works.',
    'look_here' => 'Look here first',

    // HTML
    'html_quote' => 'a quote mark (") is missing or does not match in this <:tag> tag. Quotes always come in pairs, like href="#about".',
    'html_missing_lt' => 'the < is missing before :tag>. A tag always starts with <, like <:tag>.',
    'html_space_after_lt' => 'remove the space after <. Write <:tag> with no space.',
    'html_unknown_tag_suggest' => '<:word> is not an HTML tag. Did you mean <:suggestion>?',
    'html_not_closed' => '<:tag> is never closed. Add </:tag> where it should end.',
    'html_extra_close' => 'there is a </:tag> here, but no <:tag> before it. Remove it, or add <:tag> where it should start.',

    // CSS
    'css_missing_colon' => 'a colon (:) is missing between the property and its value. Write it like this: :example',
    'css_missing_semicolon' => 'a semicolon (;) is missing at the end of this line.',
    'css_unknown_property' => 'the computer does not know ":word". Check its spelling.',
    'css_unknown_property_suggest' => 'the computer does not know ":word". Did you mean ":suggestion"?',
    'css_bad_value' => '":value" is not a value the computer knows for :property.',
    'css_bad_value_suggest' => '":value" is not a value the computer knows for :property. Did you mean ":suggestion"?',
    'css_empty_value' => ':property has no value after the colon (:).',
    'css_missing_braces' => 'this style needs curly braces { } around it, like h1 { color: red; }',
    'css_missing_open' => 'a { is missing after the name of what you style, like h1 {',
    'css_not_closed' => 'this { is never closed. Add } at the end of the rule.',
    'css_extra_brace' => 'there is a } here without a { before it.',

    // JavaScript
    'js_no_element_id' => 'your code looks for id=":name", but no element on your page has that id. Check the name, or add id=":name" to the element in your HTML.',
    'js_no_element_selector' => 'your code looks for ":name", but your page has no such element. Check the name, or add it to your HTML.',
    'js_no_element' => 'your code uses an element that is not on your page, so it found nothing. Check the names in your code and in your HTML.',
    'js_not_defined' => 'the computer does not know the word ":word". Check its spelling: capital letters count too.',
    'js_not_function' => '":word" is not a command the computer knows. Check its spelling, like querySelector or addEventListener.',
    'js_apostrophe' => 'the \' inside your text ends the text too early. Put the text between double quotes instead, like "I\'m here".',
    'js_quote' => 'a quote mark is missing. Text always starts and ends with the same quote, like \'Hi!\' or "Hi!".',
    'js_syntax' => 'something is missing or extra on this line: a quote, a bracket ( ) or { }, or a comma.',
    'js_other' => 'your JavaScript stopped on this line. Check it carefully, letter by letter.',
];
