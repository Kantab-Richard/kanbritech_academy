<h2>Understand the topic</h2>
<p>Header cells describe rows or columns. Use th rather than merely bold text in td, and supply scope when the relationship is simple. For complex multi-level tables, explicit id and headers associations may be needed. Prefer a simpler table whenever possible because a visually impressive header arrangement can be difficult to interpret nonvisually.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Workshop places&lt;/caption&gt;&lt;thead&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Class&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Places&lt;/th&gt;&lt;/tr&gt;&lt;/thead&gt;&lt;tbody&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;HTML&lt;/th&gt;&lt;td&gt;12&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;CSS&lt;/th&gt;&lt;td&gt;8&lt;/td&gt;&lt;/tr&gt;&lt;/tbody&gt;&lt;/table&gt;</code></pre>
<p>Class and Places are column headers. HTML and CSS are row headers. A cell such as 12 can therefore be understood as the number of places for HTML.</p>
<h2>Practice</h2>
<p>Write a row header for a course named Python.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;Python&lt;/th&gt;&lt;td&gt;10&lt;/td&gt;&lt;/tr&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>A bold td is still a data cell. Visual weight alone does not establish a header relationship.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
