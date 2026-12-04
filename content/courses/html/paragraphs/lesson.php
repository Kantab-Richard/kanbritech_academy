<h2>Understand the topic</h2>
<p>Use p for a paragraph of related prose. HTML normally collapses repeated whitespace, so several spaces or source line breaks do not create matching gaps on the page. Use separate paragraphs for separate ideas. br is appropriate for line breaks within an address or poem, while hr marks a thematic break between sections of content.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;Our library opens at nine.&lt;/p&gt;
&lt;p&gt;Members may borrow three books.&lt;/p&gt;
&lt;hr&gt;
&lt;p&gt;Library desk&lt;br&gt;12 Market Road&lt;br&gt;Accra&lt;/p&gt;</code></pre>
<p>Each p forms a paragraph. The address-like lines use br because the line boundaries matter. hr separates the rules from the location information.</p>
<h2>Practice</h2>
<p>Create two paragraphs about a hobby and put the meeting address on three lines.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;p&gt;I enjoy photography.&lt;/p&gt;
&lt;p&gt;We meet on Saturdays.&lt;/p&gt;
&lt;p&gt;Photo club&lt;br&gt;8 Garden Lane&lt;br&gt;Kumasi&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not create layout spacing with repeated br elements or empty paragraphs. Use margin and padding in CSS.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
