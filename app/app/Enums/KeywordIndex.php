<?php

namespace App\Enums;

/** Index in which the words of a language are searched: claude/features/language-search.md. */
enum KeywordIndex
{
    /** Languages with spaces between words. */
    case Words;
    /** Asian languages without spaces between words. */
    case Spaceless;
    /** Languages with a class of their own in app/Languages/Custom. */
    case Custom;
}
