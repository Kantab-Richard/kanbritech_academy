<h2>Understand the topic</h2>
<p>colgroup and col describe groups of table columns. They appear after any caption and before the row groups. A col span can represent several adjacent columns. Only certain CSS effects, including column backgrounds and widths, apply as expected to columns; properties such as text alignment usually need to be applied to cells themselves.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Workshop places&lt;/caption&gt;&lt;colgroup&gt;&lt;col style=&quot;background: #dcfce7;&quot;&gt;&lt;col&gt;&lt;/colgroup&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Class&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Places&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;HTML&lt;/td&gt;&lt;td&gt;12&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>The first col gives the first column a pale background. A cell background can paint over a column background.</p>
<h2>Practice</h2>
<p>Group the first two columns of a three-column table.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;colgroup&gt;&lt;col span=&quot;2&quot; style=&quot;background: #e0f2fe;&quot;&gt;&lt;col&gt;&lt;/colgroup&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not put cells inside colgroup. It describes columns but does not contain row data.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
