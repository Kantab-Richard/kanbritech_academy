<h2>Understand the topic</h2>
<p>Percent encoding represents bytes within URL components. Reserved characters such as &amp;, =, ?, and # can change URL structure, so encode user-supplied values before constructing a query. URLSearchParams is useful for query strings. encodeURIComponent is useful for an individual component. Decoding malformed input can fail; treat external URL data as untrusted.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Common encoded component characters&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Character&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Encoding&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;Space&lt;/td&gt;&lt;td&gt;%20; form-style query encoding often uses +&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;&amp;amp;&lt;/td&gt;&lt;td&gt;%26&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;=&lt;/td&gt;&lt;td&gt;%3D&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;?&lt;/td&gt;&lt;td&gt;%3F&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;#&lt;/td&gt;&lt;td&gt;%23&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;+&lt;/td&gt;&lt;td&gt;%2B&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>A plus sign used as literal data is different from a plus representing a space in form-style query serialization.</p>
<h2>Practice</h2>
<p>Encode the value A+B as one query parameter with URLSearchParams.</p>
<details><summary>Show a suggested answer</summary><pre><code>new URLSearchParams({ q: &quot;A+B&quot; }).toString();
// q=A%2BB</code></pre></details>
<h2>Common mistake</h2>
<p>Do not encode an entire URL with encodeURIComponent when you need its slashes, colon, and separators to retain their structural meaning.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
