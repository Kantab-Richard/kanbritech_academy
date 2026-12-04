<h2>Understand the topic</h2>
<p>Responsive pages adapt to the available space rather than assuming a fixed screen width. Include viewport metadata, allow text to wrap, constrain media, and use flexible CSS layouts. A media query changes presentation when a condition matches. Start with a readable narrow layout and introduce columns only when the content has enough room.</p>
<h2>Worked example</h2>
<pre><code>&lt;style&gt;
.subjects { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr)); }
.subjects section { border: 1px solid #64748b; padding: 1rem; }
&lt;/style&gt;
&lt;div class=&quot;subjects&quot;&gt;&lt;section&gt;&lt;h2&gt;HTML&lt;/h2&gt;&lt;p&gt;Structure&lt;/p&gt;&lt;/section&gt;&lt;section&gt;&lt;h2&gt;CSS&lt;/h2&gt;&lt;p&gt;Presentation&lt;/p&gt;&lt;/section&gt;&lt;/div&gt;</code></pre>
<p>The grid automatically changes the number of columns. The inner min prevents its minimum track size from exceeding a very narrow container.</p>
<h2>Practice</h2>
<p>Write CSS that keeps images within their container without distorting them.</p>
<details><summary>Show a suggested answer</summary><pre><code>img { max-width: 100%; height: auto; }</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume a viewport tag alone makes a page responsive. Fixed widths, long strings, and oversized media can still cause overflow.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
