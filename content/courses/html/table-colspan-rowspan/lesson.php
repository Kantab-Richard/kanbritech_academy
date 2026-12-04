<h2>Understand the topic</h2>
<p>colspan lets a cell span multiple columns, and rowspan lets it span multiple rows. Count the resulting grid carefully so each row covers the same logical columns. Spanning cells can express real groupings, but complicated merges make tables harder to maintain and navigate. Keep header associations clear and choose simple layouts where possible.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Course days&lt;/caption&gt;
&lt;tr&gt;&lt;th colspan=&quot;2&quot; scope=&quot;colgroup&quot;&gt;Weekend classes&lt;/th&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Saturday&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Sunday&lt;/th&gt;&lt;/tr&gt;
&lt;tr&gt;&lt;td&gt;HTML&lt;/td&gt;&lt;td&gt;CSS&lt;/td&gt;&lt;/tr&gt;
&lt;/table&gt;</code></pre>
<p>The first header spans two columns, matching the two cells in each later row. It names a column group rather than a single data column.</p>
<h2>Practice</h2>
<p>Write a data cell that spans three columns.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;td colspan=&quot;3&quot;&gt;No classes on public holidays&lt;/td&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not add extra cells under a rowspan as if the spanning cell occupied no space. Sketch the grid before coding.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
