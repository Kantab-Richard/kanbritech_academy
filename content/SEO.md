# Search discovery for Kanbritech Academy

No sitemap, metadata or schema guarantees indexing, rankings, recommendations,
rich results, or traffic. Publish useful original lessons that fully answer a
specific learner's question. A short mention of a subject does not make this
website the best answer to every query about that subject. Do not add unrelated
keywords, fabricated ratings, empty doorway pages, or mass-generated thin lessons.

## Implemented

- /sitemap.xml is generated from published file manifests. It includes the home
  page, readable /site-map directory, nonempty free lesson files, and paid-course
  public entry pages. Drafts, private lessons, API/auth/admin/account pages and
  duplicate free course entry URLs are excluded. Database-only legacy courses
  are not included: author current courses in content/courses.
- lastmod uses actual manifest/lesson/example modification times, not the current
  request time. No meaningless priority or changefreq promises are included.
- /site-map lists actual courses and free lesson links, including nested topics,
  as server-rendered HTML. Links appear in home/course footers.
- Lesson pages have topic-specific titles, descriptions, canonical links,
  Open Graph metadata, LearningResource and breadcrumb structured data. Metadata
  updates after AJAX topic navigation too. The directory has Course/ItemList
  data without invented ratings, students, certificates or course outcomes.
- Free course URLs without topic canonicalize to their first lesson. Paid course
  topic variants are noindex; only their public course entry can be indexed.
- Invalid topics return 404. Local/non-production environments block indexing.
- Production robots.txt advertises the sitemap and discourages private endpoint
  crawling. Private routes also receive noindex headers and still enforce auth;
  robots.txt is NOT access control. Login/registration remain crawlable so search
  engines can see their noindex headers.

## Launch checklist

1. Set APP_ENV=production and APP_URL to the final HTTPS domain in the hosting
   environment. Production domain: https://kanbritech.com. Do not change
   the local development URL to a live domain. These URLs use APP_URL, never an
   untrusted Host header. Use one canonical host consistently.
2. Verify /robots.txt and /sitemap.xml on the LIVE host. Local robots deliberately
   says Disallow: /. Check that the live pages do not have a staging noindex tag.
3. Add the live property to Google Search Console and verify ownership, preferably
   through DNS. Submit sitemap.xml in its Sitemaps report. This work does not
   verify ownership or submit anything on your behalf.
4. Inspect representative live lesson URLs in Search Console. Validate visible
   structured data using Google's testing tools. Monitor indexing, impressions,
   queries, click-through rates, and errors after launch, not promised rankings.
5. Share useful Academy lessons with relevant learners; avoid buying links or
   keyword spam.
6. Expand subjects with original explanations, worked examples, exercises and
   reviewed solutions. Maintain accuracy, author/reviewer information and genuine
   update history. Improve pages based on actual search queries and learner needs.

This sitemap supports up to 50,000 URLs. Split it into sitemap files and an index
before growing beyond that limit. Update any DB-only publishing workflows to
extend discovery if you return to database-authored courses in future.

References:
- https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap
- https://developers.google.com/search/docs/crawling-indexing/sitemaps/overview
- https://developers.google.com/search/docs/essentials/spam-policies
