<h2>Understand the topic</h2>
<p>HTML has elements for code and technical text. code identifies a code fragment, pre preserves whitespace, kbd marks user input, samp marks program output, and var marks a variable. Combine pre and code for multi-line examples. Escape markup inside a displayed example so the browser shows the tags rather than interpreting them.</p>
<h2>Worked example</h2>
<pre><code>&lt;p&gt;Save with &lt;kbd&gt;Ctrl&lt;/kbd&gt; + &lt;kbd&gt;S&lt;/kbd&gt;.&lt;/p&gt;
&lt;pre&gt;&lt;code&gt;&amp;lt;p&amp;gt;Hello&amp;lt;/p&amp;gt;&lt;/code&gt;&lt;/pre&gt;
&lt;p&gt;The program prints &lt;samp&gt;Ready&lt;/samp&gt;.&lt;/p&gt;
&lt;p&gt;Let &lt;var&gt;n&lt;/var&gt; be the number of learners.&lt;/p&gt;</code></pre>
<p>The escaped paragraph appears as code. pre preserves line breaks, while code provides the semantic description.</p>
<h2>Practice</h2>
<p>Display the literal HTML &lt;h1&gt;Welcome&lt;/h1&gt; in a code block.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;pre&gt;&lt;code&gt;&amp;lt;h1&amp;gt;Welcome&amp;lt;/h1&amp;gt;&lt;/code&gt;&lt;/pre&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Unescaped &lt; characters can start real tags. Escape &amp;, &lt;, and &gt; when displaying markup.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
