<h2>Understand the topic</h2>
<p>A table represents data whose meaning depends on rows and columns. Use table, tr, th, and td for the structure, and caption to describe the dataset. thead and tbody group header and body rows. Header cells identify relationships so people using assistive technology can understand the data. Use CSS layouts rather than tables for arranging a page.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Workshop places&lt;/caption&gt;&lt;thead&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Class&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Places&lt;/th&gt;&lt;/tr&gt;&lt;/thead&gt;&lt;tbody&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;HTML&lt;/th&gt;&lt;td&gt;12&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;CSS&lt;/th&gt;&lt;td&gt;8&lt;/td&gt;&lt;/tr&gt;&lt;/tbody&gt;&lt;/table&gt;</code></pre>
<p>Each row contains a class name and a place count. scope=&quot;col&quot; identifies column headers and scope=&quot;row&quot; identifies class labels. The caption names the whole table.</p>
<h2>Practice</h2>
<p>Add a JavaScript row with six available places.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;tr&gt;&lt;th scope=&quot;row&quot;&gt;JavaScript&lt;/th&gt;&lt;td&gt;6&lt;/td&gt;&lt;/tr&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not use empty cells or spaces to line up ordinary page content. Reserve tables for genuinely tabular information.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
