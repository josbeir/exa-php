<?php

declare(strict_types=1);

namespace Exa\Search;

/**
 * Data categories exposed by Search.
 */
enum SearchCategory: string
{
    case Company = 'company';
    case Publication = 'publication';
    case News = 'news';
    case PersonalSite = 'personal site';
    case FinancialReport = 'financial report';
    case People = 'people';
}
