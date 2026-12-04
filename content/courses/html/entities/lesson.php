<h2>Understand the topic</h2>
<p>Character references represent characters that would otherwise be ambiguous or inconvenient in HTML source. &amp;lt; represents a less-than sign and &amp;amp; represents an ampersand. Numeric references use a decimal or hexadecimal code point. Ordinary Unicode text is usually clearer for normal prose when the document uses UTF-8. Escape characters whenever inserting untrusted text into markup.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;Write &amp;lt;h1&amp;gt; for a main heading.&lt;/p&gt;
&lt;p&gt;Tea &amp;amp; coffee&lt;/p&gt;
&lt;p&gt;Copyright: &amp;copy; or &amp;#169;&lt;/p&gt;</code></pre>
<p>The browser resolves character references into visible characters. In the first line, the heading syntax is text rather than a real heading element.</p>
<h2>Practice</h2>
<p>Display the literal text A &lt; B &amp; C.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;p&gt;A &amp;lt; B &amp;amp; C&lt;/p&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not double-escape already escaped content unless you intentionally want visitors to see the entity spelling.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
