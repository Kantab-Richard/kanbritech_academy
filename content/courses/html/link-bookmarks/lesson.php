<h2>Understand the topic</h2>
<p>A bookmark is a link to a fragment identifier in a document. Give the target a unique id and use # followed by that id in href. You can also append a fragment to another page URL. Bookmarks are useful for long articles, navigation lists, and direct links to a specific section.</p>
<h2>Worked example</h2>
<pre><code>&lt;nav aria-label=&quot;On this page&quot;&gt;&lt;a href=&quot;#fees&quot;&gt;Jump to fees&lt;/a&gt;&lt;/nav&gt;
&lt;section id=&quot;fees&quot;&gt;&lt;h2&gt;Fees&lt;/h2&gt;&lt;p&gt;The introductory class is free.&lt;/p&gt;&lt;/section&gt;</code></pre>
<p>The browser updates the URL fragment and moves to the target section. A sticky header may require scroll-margin-top on targets so their headings remain visible.</p>
<h2>Practice</h2>
<p>Link to the schedule section on events.html.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;a href=&quot;events.html#schedule&quot;&gt;View the event schedule&lt;/a&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>An id must be unique in the document. Repeating the same id makes the destination ambiguous.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
