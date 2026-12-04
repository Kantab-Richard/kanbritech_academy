<h2>Understand the topic</h2>
<p>URL encoding represents characters in URL components using percent-encoded bytes. Spaces and reserved punctuation can change how a URL is interpreted. Encode individual parameter values rather than encoding a whole assembled URL. HTML escaping is a separate step when placing the finished URL in an attribute. URLSearchParams handles query values without hand-building separators.</p>
<h2>Worked example</h2>
<pre><code>const params = new URLSearchParams({ q: &quot;HTML &amp; CSS&quot;, level: &quot;beginner&quot; });
const url = &quot;/search?&quot; + params.toString();
// /search?q=HTML+%26+CSS&amp;level=beginner</code></pre>
<p>The ampersand inside the search text becomes %26, while the query separator between q and level remains an ampersand.</p>
<h2>Practice</h2>
<p>Build query parameters for a name value of Ama Mensah using URLSearchParams.</p>
<details><summary>Show a suggested answer</summary><pre><code>const params = new URLSearchParams({ name: &quot;Ama Mensah&quot; });
// name=Ama+Mensah</code></pre></details>
<h2>Common mistake</h2>
<p>Do not confuse &amp;amp; in HTML markup with %26 in a URL parameter. They are different encodings for different contexts.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
