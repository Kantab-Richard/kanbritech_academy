<h2>Understand the topic</h2>
<p>Borders make cell boundaries visible. Apply border properties to header and data cells, then decide whether adjacent borders should collapse into one line. border-collapse: collapse is often suitable for compact data tables. Keep border contrast sufficient, but avoid heavy decoration that distracts from values or obscures row relationships.</p>
<h2>Worked example</h2>
<pre><code>&lt;style&gt;table { border-collapse: collapse; } th, td { border: 1px solid #475569; padding: .5rem; }&lt;/style&gt;&lt;table&gt;&lt;caption&gt;Workshop places&lt;/caption&gt;&lt;thead&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Class&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Places&lt;/th&gt;&lt;/tr&gt;&lt;/thead&gt;&lt;tbody&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;HTML&lt;/th&gt;&lt;td&gt;12&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;CSS&lt;/th&gt;&lt;td&gt;8&lt;/td&gt;&lt;/tr&gt;&lt;/tbody&gt;&lt;/table&gt;</code></pre>
<p>Without collapsed borders, adjacent cells can display separate lines. The CSS affects appearance; header and data elements still express the table structure.</p>
<h2>Practice</h2>
<p>Give all cells a thin solid border and collapse shared edges.</p>
<details><summary>Show a suggested answer</summary><pre><code>table { border-collapse: collapse; }
th, td { border: 1px solid #64748b; }</code></pre></details>
<h2>Common mistake</h2>
<p>Avoid obsolete border attributes for new work. Put presentation rules in CSS.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
