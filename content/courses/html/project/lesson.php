<h2>Understand the topic</h2>
<p>Build a small community event page using the concepts studied so far. A project combines content, document structure, navigation, and images instead of testing isolated syntax. Decide what a visitor needs to know: event name, purpose, location, date, and contact details. Build a readable page without CSS first, then add simple styling.</p>
<h2>Worked example</h2>
<pre><code>&lt;header&gt;&lt;h1&gt;Community Reading Day&lt;/h1&gt;&lt;a href=&quot;#programme&quot;&gt;Programme&lt;/a&gt;&lt;/header&gt;
&lt;main&gt;
  &lt;p&gt;Join us at the local library.&lt;/p&gt;
  &lt;section id=&quot;programme&quot;&gt;&lt;h2&gt;Programme&lt;/h2&gt;&lt;ul&gt;&lt;li&gt;10:00 Story time&lt;/li&gt;&lt;li&gt;11:00 Book swap&lt;/li&gt;&lt;/ul&gt;&lt;/section&gt;
&lt;/main&gt;
&lt;footer&gt;&lt;a href=&quot;mailto:library@example.com&quot;&gt;Contact the library&lt;/a&gt;&lt;/footer&gt;</code></pre>
<p>The example supplies a simple structure. Extend it with actual content, a descriptive title, and an accessible image when one is useful.</p>
<h2>Practice</h2>
<p>Add a venue section, a date marked with time, and a link to that section from the header.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;a href=&quot;#venue&quot;&gt;Venue&lt;/a&gt;
&lt;section id=&quot;venue&quot;&gt;&lt;h2&gt;Venue&lt;/h2&gt;&lt;p&gt;Central Library&lt;/p&gt;&lt;time datetime=&quot;2026-11-07&quot;&gt;7 November 2026&lt;/time&gt;&lt;/section&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not focus on decoration before checking that the essential event information is complete and the links work.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
